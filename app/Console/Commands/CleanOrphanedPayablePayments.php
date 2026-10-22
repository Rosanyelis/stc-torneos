<?php

namespace App\Console\Commands;

use App\Models\AccountPayable;
use App\Models\AccountPayablePayment;
use App\Models\EventMovement;
use Illuminate\Console\Command;

class CleanOrphanedPayablePayments extends Command
{
    protected $signature = 'payments:clean-orphaned-payables {--dry-run : Solo mostrar qué se eliminaría}';

    protected $description = 'Elimina pagos de cuentas por pagar vinculados a movimientos cancelados';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        $paymentIds = EventMovement::query()
            ->where('status', 'Cancelado')
            ->whereNotNull('account_payable_payment_id')
            ->pluck('account_payable_payment_id')
            ->unique()
            ->values();

        if ($paymentIds->isEmpty()) {
            $this->info('No se encontraron pagos huérfanos de movimientos cancelados.');
            return self::SUCCESS;
        }

        $payments = AccountPayablePayment::whereIn('id', $paymentIds)->get();

        foreach ($payments as $payment) {
            $this->warn(sprintf(
                'Pago #%d | Cuenta #%d | Monto: %s | %s',
                $payment->id,
                $payment->account_payable_id,
                number_format((float) $payment->amount, 2, ',', '.'),
                $payment->description ?? 'Sin descripción'
            ));
        }

        if ($dryRun) {
            $this->info('Modo dry-run: no se eliminó ningún registro.');
            return self::SUCCESS;
        }

        $accountIds = [];

        foreach ($payments as $payment) {
            $accountIds[] = $payment->account_payable_id;
            $payment->delete();
            $this->line("Eliminado pago ID: {$payment->id}");
        }

        foreach (array_unique($accountIds) as $accountId) {
            $account = AccountPayable::find($accountId);
            if ($account) {
                $account->updateStatusAfterPayment();
                $this->line("Estado actualizado para cuenta #{$accountId}: {$account->fresh()->status}");
            }
        }

        $this->info('Limpieza completada.');

        return self::SUCCESS;
    }
}
