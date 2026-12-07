<?php

namespace App\Actions\Patients;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Current patients that may be the same person, ignoring case and accents:
 *
 * - same full name; or
 * - same birth date, paternal surname and first given name; or
 * - same phone (last 9 digits) or same e-mail, and same first given name.
 *
 * Siblings usually share surnames and the family phone, so a match always
 * needs the given name too. This only WARNS: nothing is ever merged
 * automatically. Identity documents are unique, so they are not compared.
 */
class FindPossibleDuplicates
{
    public const LIMIT = 5;

    /**
     * @param  array{given_names: string, paternal_surname: string, maternal_surname: string|null, birth_date: string, phone: string|null, email: string|null}  $data
     * @return Collection<int, Patient>
     */
    public function handle(array $data, ?Patient $except = null): Collection
    {
        $fullName = trim($data['given_names'].' '.$data['paternal_surname'].' '.($data['maternal_surname'] ?? ''));
        $firstName = Str::before($data['given_names'], ' ');
        $phone = substr((string) preg_replace('/\D/', '', $data['phone'] ?? ''), -9);
        $email = $data['email'] !== null ? mb_strtolower($data['email']) : null;

        $sameFirstName = 'split_part('.Patient::normalizedSql('given_names').", ' ', 1) = ".Patient::normalizedSql('?');

        return Patient::query()
            ->notMerged()
            ->when($except !== null, fn (Builder $query) => $query->whereKeyNot($except?->id))
            ->where(function (Builder $query) use ($fullName, $firstName, $data, $phone, $email, $sameFirstName): void {
                $query->whereRaw('search_name = '.Patient::normalizedSql('?'), [$fullName])
                    ->orWhere(fn (Builder $query) => $query
                        ->where('birth_date', $data['birth_date'])
                        ->whereRaw(Patient::normalizedSql('paternal_surname').' = '.Patient::normalizedSql('?'), [$data['paternal_surname']])
                        ->whereRaw($sameFirstName, [$firstName]))
                    ->when(strlen($phone) >= 6, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                        ->whereRaw("right(regexp_replace(coalesce(phone, ''), '[^0-9]', '', 'g'), 9) = ?", [$phone])
                        ->whereRaw($sameFirstName, [$firstName])))
                    ->when($email !== null, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                        ->whereRaw('lower(email) = ?', [$email])
                        ->whereRaw($sameFirstName, [$firstName])));
            })
            ->with(['primaryIdentifier', 'registeredBranch:id,code,name'])
            ->orderBy('paternal_surname')
            ->orderBy('given_names')
            ->orderBy('id')
            ->limit(self::LIMIT)
            ->get();
    }

    /**
     * Candidates for an existing patient (its own data).
     *
     * @return Collection<int, Patient>
     */
    public function forPatient(Patient $patient): Collection
    {
        return $this->handle([
            'given_names' => $patient->given_names,
            'paternal_surname' => $patient->paternal_surname,
            'maternal_surname' => $patient->maternal_surname,
            'birth_date' => $patient->birth_date->toDateString(),
            'phone' => $patient->phone,
            'email' => $patient->email,
        ], $patient);
    }
}
