<?php

namespace App\Exchange\Actions;

use App\Exchange\Data\TemplateData;
use App\Exchange\Models\ExchangeTemplate;
use App\Identity\Models\Company;
use App\Models\User;
use App\Support\Services\Audit;
use Illuminate\Support\Facades\DB;

final class RegisterTemplate
{
    public function execute(User $user, int $company, TemplateData $data): int
    {
        return DB::transaction(function () use ($user, $company, $data) {
            Company::lockForUpdate()->findOrFail($company);
            $data->check($company);

            $template = ExchangeTemplate::create([
                'company_id' => $company,
                'user_id' => $user->id,
                'name' => $data->name,
                'columns' => $data->columns,
            ]);
            Audit::record('exchange.template', 'exchange_templates', $template->id, [
                'company_id' => $company,
                'columns' => $data->columns,
            ]);

            return $template->id;
        });
    }
}
