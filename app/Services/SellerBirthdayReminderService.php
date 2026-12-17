<?php

namespace App\Services;

use App\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SellerBirthdayReminderService
{
    public function forCompany(int $companyId, ?Carbon $today = null): Collection
    {
        $today = ($today ?? today())->copy()->startOfDay();
        $tomorrow = $today->copy()->addDay();

        return $this->sellerUsersForCompany($companyId)
            ->map(function ($seller) use ($today, $tomorrow) {
                $birthday = Carbon::parse($seller->birthday);
                $birthdayKey = $birthday->format('m-d');
                $daysUntil = $birthdayKey === $today->format('m-d')
                    ? 0
                    : ($birthdayKey === $tomorrow->format('m-d') ? 1 : null);

                if ($daysUntil === null) {
                    return null;
                }

                return [
                    'name' => trim(($seller->name ?? '') . ' ' . ($seller->last_name ?? '')) ?: 'Vendedor',
                    'birthday' => $birthday,
                    'days_until' => $daysUntil,
                ];
            })
            ->filter()
            ->sortBy('days_until')
            ->values();
    }

    public function forMonth(int $companyId, ?Carbon $month = null): Collection
    {
        $month = ($month ?? now())->copy();

        return $this->sellerUsersForCompany($companyId)
            ->map(function ($seller) use ($month) {
                $birthday = Carbon::parse($seller->birthday);
                if ($birthday->month !== $month->month) {
                    return null;
                }

                return [
                    'name' => trim(($seller->name ?? '') . ' ' . ($seller->last_name ?? '')) ?: 'Vendedor',
                    'birthday' => $birthday,
                ];
            })
            ->filter()
            ->sortBy(function ($seller) {
                return $seller['birthday']->day;
            })
            ->values();
    }

    private function sellerUsersForCompany(int $companyId): Collection
    {
        $sellerEmails = DB::connection('company')
            ->table('vendedores')
            ->whereNotNull('email')
            ->pluck('email')
            ->map(function ($email) {
                return strtolower(trim((string) $email));
            })
            ->filter()
            ->unique()
            ->values();

        if ($sellerEmails->isEmpty()) {
            return collect();
        }

        return User::query()
            ->where('company_id', $companyId)
            ->whereNotNull('birthday')
            ->whereIn(DB::raw('LOWER(TRIM(email))'), $sellerEmails)
            ->get(['name', 'last_name', 'birthday']);
    }
}
