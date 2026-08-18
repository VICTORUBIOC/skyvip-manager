<?php

namespace App\Actions\Quotes;

use App\Enums\Passengers\PassengerDocumentType;
use App\Models\Quote;
use App\ValueObjects\Quotes\QuotePassengerData;
use InvalidArgumentException;

class SyncQuotePassengers
{
    /**
     * @param  list<QuotePassengerData>  $passengers
     */
    public function handle(Quote $quote, array $passengers): void
    {
        $normalized = $this->validatedPassengers($passengers);

        $quote->passengers()->delete();
        $quote->passengers()->createMany($normalized);
    }

    /**
     * @param  list<QuotePassengerData>  $passengers
     * @return list<array{document_type: string, document_number: string, names: string}>
     */
    private function validatedPassengers(array $passengers): array
    {
        if ($passengers === []) {
            throw new InvalidArgumentException('La cotización debe incluir al menos un pasajero válido.');
        }

        $documents = [];

        return array_map(function (QuotePassengerData $passenger) use (&$documents): array {
            $documentType = PassengerDocumentType::tryFrom($passenger->documentType);
            $documentNumber = trim($passenger->documentNumber);
            $names = trim($passenger->names);

            if (! $documentType instanceof PassengerDocumentType) {
                throw new InvalidArgumentException('Seleccione cédula o pasaporte para cada pasajero.');
            }

            if ($documentNumber === '' || mb_strlen($documentNumber) > 64 || preg_match('/^[A-Za-z0-9-]+$/', $documentNumber) !== 1) {
                throw new InvalidArgumentException('El documento de cada pasajero es obligatorio y debe contener solo letras, números o guiones.');
            }

            if ($names === '' || mb_strlen($names) > 255) {
                throw new InvalidArgumentException('Los nombres de cada pasajero son obligatorios.');
            }

            $documentKey = $documentType->value.':'.mb_strtoupper($documentNumber);
            if (isset($documents[$documentKey])) {
                throw new InvalidArgumentException('No puede registrar el mismo documento más de una vez en el manifiesto.');
            }

            $documents[$documentKey] = true;

            return [
                'document_type' => $documentType->value,
                'document_number' => $documentNumber,
                'names' => $names,
            ];
        }, $passengers);
    }
}
