<?php

namespace App\Mcp\Tools\Relationship;

use App\Mcp\Tools\Relationship\Concerns\ResolvesContact;
use App\Models\Relationship;
use App\Support\Birthday;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

#[Description('Actualiza datos de un contacto existente: nombre, apodo, círculo, cumpleaños, ocupación, dirección, ciudad, documento o notas; también lo archiva o registra que hablaron hoy. Para teléfonos, correos y redes usa add-contact-method-tool y remove-contact-method-tool.')]
class UpdateContactTool extends Tool
{
    use ResolvesContact;

    public function handle(Request $request): Response
    {
        $currentYear = (int) now()->year;

        $data = $request->validate([
            'contact_id' => ['nullable', 'string'],
            'name' => ['nullable', 'string'],
            'full_name' => ['sometimes', 'string', 'max:255'],
            'nickname' => ['sometimes', 'nullable', 'string', 'max:120'],
            'category' => ['sometimes', 'string', \Illuminate\Validation\Rule::in(array_keys(\App\Support\CategoryCatalog::options('contacts')))],
            'circle_name' => ['sometimes', 'nullable', 'string'],
            'birthday_month' => ['sometimes', 'nullable', 'integer', 'between:1,12'],
            'birthday_day' => ['sometimes', 'nullable', 'integer', 'between:1,31'],
            'birthday_year' => ['sometimes', 'nullable', 'integer', 'between:1900,'.$currentYear],
            'contact_frequency_days' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:3650'],
            'general_notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'pronouns' => ['sometimes', 'nullable', 'string', 'max:60'],
            'occupation' => ['sometimes', 'nullable', 'string', 'max:150'],
            'organization' => ['sometimes', 'nullable', 'string', 'max:150'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'neighborhood' => ['sometimes', 'nullable', 'string', 'max:120'],
            'address_details' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:120'],
            'document_type' => ['sometimes', 'nullable', 'string', 'in:'.implode(',', array_keys(Relationship::DOCUMENT_TYPES))],
            'document_number' => ['sometimes', 'nullable', 'string', 'max:40'],
            'archived' => ['sometimes', 'nullable', 'boolean'],
            'mark_contacted' => ['sometimes', 'nullable', 'boolean'],
        ]);

        $relationship = $this->resolveContact($data['contact_id'] ?? null, $data['name'] ?? null);
        if ($relationship instanceof Response) {
            return $relationship;
        }

        $month = $data['birthday_month'] ?? $relationship->birthday_month;
        $day = $data['birthday_day'] ?? $relationship->birthday_day;
        if ($month && $day && ! Birthday::isValidCombination($month, $day)) {
            return Response::error('La combinación de día y mes de cumpleaños no existe.');
        }

        $updates = array_intersect_key($data, array_flip([
            'full_name', 'nickname', 'category', 'birthday_month', 'birthday_day', 'birthday_year', 'contact_frequency_days', 'general_notes',
            'pronouns', 'occupation', 'organization', 'address', 'neighborhood', 'address_details', 'city', 'document_type', 'document_number',
        ]));

        if (! empty($updates['document_number']) && empty($updates['document_type'] ?? $relationship->document_type)) {
            return Response::error('Indica document_type junto con document_number.');
        }

        if (array_key_exists('circle_name', $data)) {
            $circleId = $this->resolveCircleId($data['circle_name']);
            if ($circleId instanceof Response) {
                return $circleId;
            }
            $updates['circle_id'] = $circleId;
        }

        if (isset($data['archived'])) {
            $updates['is_archived'] = (bool) $data['archived'];
            $updates['archived_at'] = $data['archived'] ? now() : null;
        }

        $contacted = ! empty($data['mark_contacted']);

        if ($updates === [] && ! $contacted) {
            return Response::error('No se indicó ningún campo para actualizar.');
        }

        if ($updates !== []) {
            $relationship->update($updates);
        }
        if ($contacted) {
            // CHG-192: el contacto queda en el historial como un mensaje de hoy.
            \App\Support\Relationships\RelationshipInteractions::record($relationship, 'message');
        }

        $message = "Contacto actualizado: \"{$relationship->displayName()}\" (id: {$relationship->id}).";

        if (array_key_exists('birthday_month', $updates) || array_key_exists('birthday_day', $updates)) {
            $birthday = $relationship->birthday();
            $message .= $birthday ? " Cumpleaños: {$birthday->label()}." : ' Cumpleaños eliminado.';
        }

        return Response::text($message);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'archived' => $schema->boolean()
                ->description('true archiva el contacto (deja de aparecer en listas y búsquedas); false lo restaura.'),
            'mark_contacted' => $schema->boolean()
                ->description('true registra que el usuario habló con esta persona hoy (última vez en contacto).'),
            'contact_id' => $schema->string()
                ->description('Identificador (UUID) del contacto. Alternativa a "name".'),
            'name' => $schema->string()
                ->description('Nombre o apodo del contacto a actualizar. Alternativa a "contact_id".'),
            'full_name' => $schema->string()
                ->description('Nuevo nombre completo.'),
            'nickname' => $schema->string()
                ->description('Nuevo apodo.'),
            'category' => $schema->string()
                ->enum(array_keys(\App\Support\CategoryCatalog::options('contacts')))
                ->description('Nueva categoría del contacto.'),
            'circle_name' => $schema->string()
                ->description('Nombre de un círculo existente al que mover el contacto.'),
            'birthday_month' => $schema->integer()
                ->description('Mes de cumpleaños (1-12).'),
            'birthday_day' => $schema->integer()
                ->description('Día de cumpleaños (1-31).'),
            'birthday_year' => $schema->integer()
                ->description('Año de nacimiento, opcional.'),
            'contact_frequency_days' => $schema->integer()
                ->description('Cada cuántos días se sugiere retomar contacto.'),
            'general_notes' => $schema->string()
                ->description('Nuevas notas generales sobre el contacto.'),
            'pronouns' => $schema->string()
                ->description('Pronombres, opcional.'),
            'occupation' => $schema->string()
                ->description('Ocupación o profesión.'),
            'organization' => $schema->string()
                ->description('Empresa, universidad u organización.'),
            'address' => $schema->string()
                ->description('Dirección de residencia.'),
            'neighborhood' => $schema->string()
                ->description('Barrio de la dirección.'),
            'address_details' => $schema->string()
                ->description('Detalles de la dirección: apartamento, torre, conjunto o indicaciones.'),
            'city' => $schema->string()
                ->description('Ciudad donde vive.'),
            'document_type' => $schema->string()
                ->enum(array_keys(Relationship::DOCUMENT_TYPES))
                ->description('Tipo de documento: cc (cédula de ciudadanía), ce (cédula de extranjería), ti (tarjeta de identidad), passport, ppt, nit u other.'),
            'document_number' => $schema->string()
                ->description('Número de documento. Se guarda cifrado; requiere document_type.'),

        ];
    }
}
