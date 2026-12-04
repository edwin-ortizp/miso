<?php

namespace App\Providers;

use App\CalDav\AuthBackend;
use App\CalDav\PrincipalBackend;
use App\CalDav\TaskCalendarBackend;
use App\Models\DrinkLog;
use App\Models\EnergyEntry;
use App\Models\ExerciseLog;
use App\Models\Goal;
use App\Models\HealthEvent;
use App\Models\MoodEntry;
use App\Models\Relationship;
use App\Models\RelationshipEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use App\Observers\TaskCalDavObserver;
use App\Support\Habits\HabitActionRegistry;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use LaravelSabre\LaravelSabre;
use Sabre\CalDAV\CalendarRoot;
use Sabre\CalDAV\Plugin;
use Sabre\DAV\Auth\Plugin as AuthPlugin;
use Sabre\DAV\Browser\Plugin as BrowserPlugin;
use Sabre\DAV\Sync\Plugin as SyncPlugin;
use Sabre\DAVACL\Plugin as AclPlugin;
use Sabre\DAVACL\PrincipalCollection;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(\App\Services\Experience\PersonalExperience::class);
        $this->app->scoped(\App\Services\Learning\LearningVocabulary::class);
        // CHG-068: canal push; las pruebas lo reemplazan por un doble.
        $this->app->bind(\App\Services\Notifications\Push\PushGateway::class, \App\Services\Notifications\Push\WebPushGateway::class);
        // CHG-095: una instancia por petición para no repetir la misma lectura en cada componente.
        $this->app->scoped(\App\Services\Game\GameSettings::class);
        $this->app->scoped(\App\Services\Game\ModuleGuardian::class);
        $this->app->scoped(\App\Services\Game\FavoriteCompanion::class);
        $this->app->scoped(\App\Support\RequestMemo::class);
        // CHG-135: ajustes de Pomodoro leídos una vez por petición (barra de estado, temporizador global y guardián).
        $this->app->scoped(\App\Support\PomodoroSettings::class);
        $this->app->singleton(
            HabitActionRegistry::class,
            fn (): HabitActionRegistry => new HabitActionRegistry(config('habit_actions.actions', [])),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Livewire\Livewire::addPersistentMiddleware([\App\Http\Middleware\RequireOnboarding::class]);
        $canManageLogs = static fn (?User $user): bool => $user !== null
            && in_array(strtolower(trim($user->email)), config('log-viewer.allowed_emails', []), true);

        // CHG-202: el backoffice (catálogos globales) es solo del usuario administrador (id 1).
        Gate::define('admin', static fn (?User $user): bool => $user !== null && (int) $user->getKey() === 1);

        foreach (['viewLogViewer', 'downloadLogFile', 'downloadLogFolder', 'deleteLogFile', 'deleteLogFolder'] as $ability) {
            Gate::define($ability, $canManageLogs);
        }

        foreach ([\App\Models\HabitCompletion::class, Task::class, \App\Models\GoalEntry::class, \App\Models\GoalNumericEntry::class] as $source) {
            $source::observe(\App\Observers\ExperienceActivityObserver::class);
        }
        // CHG-095: lo memorizado en la petición se olvida en cuanto cambia su origen.
        $forgetGameReads = static function (): void {
            foreach ([\App\Services\Game\GameSettings::class, \App\Services\Game\ModuleGuardian::class, \App\Services\Game\FavoriteCompanion::class, \App\Support\PomodoroSettings::class] as $service) {
                if (app()->resolved($service)) {
                    app($service)->flush();
                }
            }
        };
        foreach ([\App\Models\ModuleSetting::class, \App\Models\Game\GameCompanion::class, \App\Models\Game\GameSpecies::class, \App\Models\Game\GameWeek::class, \App\Models\Game\GameTeamMember::class] as $gameSource) {
            $gameSource::saved($forgetGameReads);
            $gameSource::deleted($forgetGameReads);
        }

        // Catálogo de categorías de tareas compartido por los componentes de una misma página.
        $forgetTaskCatalog = static function (): void {
            if (app()->resolved(\App\Support\RequestMemo::class)) {
                app(\App\Support\RequestMemo::class)->flush();
            }
        };
        \App\Models\Medication::observe(\App\Observers\MedicationReminderObserver::class);
        foreach ([Task::class, \App\Models\TaskCategory::class, \App\Models\UserCategory::class] as $catalogSource) {
            $catalogSource::saved($forgetTaskCatalog);
            $catalogSource::deleted($forgetTaskCatalog);
        }

        Task::observe(TaskCalDavObserver::class);
        Task::observe(\App\Observers\GameTaskObserver::class);
        \App\Models\Game\GameDiscovery::observe(\App\Observers\Game\AlbumObserver::class);
        // Fuentes del juego (CHG-027): observan sin cambiar la lógica de cada módulo.
        \App\Models\PomodoroSession::observe(\App\Observers\Game\FocusSourceObserver::class);
        foreach ([Goal::class, \App\Models\GoalEntry::class, \App\Models\GoalNumericEntry::class] as $goalSource) {
            $goalSource::observe(\App\Observers\Game\GoalSourceObserver::class);
        }
        foreach ([DrinkLog::class, ExerciseLog::class] as $healthSource) {
            $healthSource::observe(\App\Observers\Game\HealthSourceObserver::class);
        }
        // Constancia (CHG-042): +1 xp de equipo por fuente y día.
        foreach (array_keys(\App\Observers\Game\ConsistencySourceObserver::SOURCES) as $consistencySource) {
            $consistencySource::observe(\App\Observers\Game\ConsistencySourceObserver::class);
        }
        foreach ([Task::class, \App\Models\Plan::class, Goal::class, Relationship::class] as $source) {
            $source::observe(\App\Observers\NotificationSourceObserver::class);
        }

        // Contadores separados: descubrir cómo conectarse no debe agotar el registro.
        RateLimiter::for('mcp-oauth', fn (Request $request): Limit => $request->is('oauth/register')
            ? Limit::perMinute(20)->by('register|'.$request->ip())
            : Limit::perMinute(60)->by('discovery|'.$request->ip()));

        // Clientes OAuth de MCP: access tokens cortos y refresh rotativo de un mes.
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));
        Passport::personalAccessTokensExpireIn(now()->addDays(30));
        Passport::authorizationView('auth.oauth-authorize');

        LaravelSabre::nodes(function (): array {
            $principals = app(PrincipalBackend::class);

            return [
                new PrincipalCollection($principals),
                new CalendarRoot($principals, app(TaskCalendarBackend::class)),
            ];
        });
        LaravelSabre::plugins(fn (): array => [
            new AuthPlugin(app(AuthBackend::class)),
            new AclPlugin,
            new Plugin,
            new SyncPlugin,
            new BrowserPlugin(enablePost: false),
        ]);

        Relation::enforceMorphMap([
            'goal' => Goal::class,
            'relationship' => Relationship::class,
            'health-event' => HealthEvent::class,
            'health-measurement' => \App\Models\HealthMeasurement::class,
            'medication' => \App\Models\Medication::class,
            'sleep-log' => \App\Models\SleepLog::class,
            'menstrual-cycle' => \App\Models\MenstrualCycle::class,
            'cycle-day-log' => \App\Models\CycleDayLog::class,
            'medication-intake' => \App\Models\MedicationIntake::class,
            'task' => Task::class,
            'habit-completion' => \App\Models\HabitCompletion::class,
            'pomodoro-session' => \App\Models\PomodoroSession::class,
            'goal-entry' => \App\Models\GoalEntry::class,
            'goal-numeric-entry' => \App\Models\GoalNumericEntry::class,
            'plan' => \App\Models\Plan::class,
            // Registros que puede crear un hábito al completarse, para poder deshacerlos.
            'drink-log' => DrinkLog::class,
            'exercise-log' => ExerciseLog::class,
            'mood-entry' => MoodEntry::class,
            'energy-entry' => EnergyEntry::class,
            'relationship-event' => RelationshipEvent::class,
            // Fuentes de constancia del juego (CHG-042).
            'vehicle-energy-log' => \App\Models\VehicleEnergyLog::class,
            'vehicle-expense' => \App\Models\VehicleExpense::class,
            'vehicle-maintenance-log' => \App\Models\VehicleMaintenanceLog::class,
            'journal-entry' => \App\Models\JournalEntry::class,
            'plan-visit' => \App\Models\PlanVisit::class,
            'meal-preparation' => \App\Models\MealPreparation::class,
            'prepared-meal' => \App\Models\PreparedMeal::class,
            'purchase' => \App\Models\Purchase::class,
        ]);
    }
}
