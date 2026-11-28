<?php
declare(strict_types=1);
namespace GigHub\Controllers;

use Closure;
use GigHub\Core\AuthGuard;
use GigHub\Core\Csrf;
use GigHub\Services\BankingException;
use GigHub\Services\BankingReceiptRenderer;
use GigHub\Services\WalletBankingService;
use Throwable;

final class BankingController
{
    public function __construct(private readonly AuthGuard $guard, private readonly Closure $serviceFactory, private readonly array $settings = []) {}

    public function handle(string $action, array $input = []): array
    {
        $access = $this->guard->check();
        if (!isset($access['user'])) return $access;
        $user = $access['user'];
        if (!in_array($user['role'],['client','freelancer'],true)) return self::text(403,'This account cannot access simulated banking.');
        $owner = (int)$user['id'];
        if (!in_array($action,['new','start','review','confirm','cancel','show','history','receipt','print'],true)) return self::text(404,'Page not found.');
        // Confirmation purpose depends on the server-owned saved intent, never a posted kind.
        $purpose = ['start'=>'banking_start','cancel'=>'banking_cancel'][$action] ?? null;
        if ($purpose !== null && !Csrf::valid($input['csrf_token'] ?? null,$purpose)) return self::text(403,'Your form expired. Reload the page and try again.');
        $enabled = ($this->settings['enabled'] ?? false) === true;
        $suspended = ($this->settings['suspended'] ?? true) !== false;
        if (in_array($action,['new','start'],true) && (!$enabled || $suspended)) return self::text(503,'New simulated banking transactions are unavailable.');
        try {
            $service = ($this->serviceFactory)();
            if ($action === 'start') {
                if (array_diff(array_keys($input),['kind','amount','bank_code','account_reference','request_key','csrf_token'])) throw new BankingException('Invalid banking request.');
                $fields = array_intersect_key($input,array_flip(['kind','amount','bank_code','account_reference','request_key']));
                $transaction = $service->start($owner,$fields);
                return self::redirect('review',$transaction['public_reference']);
            }
            if ($action === 'confirm' || $action === 'cancel') {
                if (array_diff(array_keys($input),$action === 'cancel' ? ['reference','csrf_token'] : ['reference','action','password','csrf_token'])) throw new BankingException('Invalid banking request.');
                $reference = self::reference($input);
                $decision = $action === 'cancel' ? 'cancel' : ($input['action'] ?? '');
                if (!is_string($decision) || !in_array($decision,$action === 'cancel' ? ['cancel'] : ['confirm','decline'],true)) throw new BankingException('Invalid simulator action.');
                $saved = $service->find($owner,$reference);
                $needsPassword = $action === 'confirm' && $decision === 'confirm';
                $confirmPurpose = $needsPassword && $saved['kind'] === 'top_up' ? 'banking_topup_confirm' : 'banking_confirm';
                if ($action === 'confirm' && !Csrf::valid($input['csrf_token'] ?? null,$confirmPurpose)) {
                    return self::text(403,'Your form expired. Reload the page and try again.');
                }
                if (!$needsPassword && array_key_exists('password',$input)) throw new BankingException('Invalid banking request.');
                $password = $input['password'] ?? null;
                unset($input['password']);
                $transaction = $needsPassword ? $service->confirmWithPassword($owner,$reference,$password) : $service->confirm($owner,$reference,$decision);
                return self::redirect('show',$transaction['public_reference']);
            }
            if ($action === 'receipt' || $action === 'print') {
                return (new BankingReceiptRenderer())->render($service->receipt($owner,self::reference($input)),$action === 'receipt');
            }
            return $this->page($action,$user,$input,$service);
        } catch (BankingException $error) {
            unset($input['password']);
            if ($action === 'confirm' && in_array($error->status,[422,429],true)) {
                try { return $this->page('review',$user,['reference'=>self::reference($input)],($this->serviceFactory)(),$error->getMessage(),$error->status); }
                catch (Throwable) { return self::text($error->status,$error->getMessage()); }
            }
            if ($action === 'start' && $error->status === 422) {
                // Malformed kind must remain a validation error, not fail while rebuilding its form.
                if (!is_string($input['kind'] ?? null) || !in_array($input['kind'],['top_up','withdrawal'],true)) {
                    $input['kind'] = $user['role'] === 'client' ? 'top_up' : 'withdrawal';
                }
                try { return $this->page('new',$user,$input,($this->serviceFactory)(),$error->getMessage(),422); }
                catch (Throwable) { return self::text(503,'Simulated banking is temporarily unavailable.'); }
            }
            return self::text($error->status,$error->getMessage());
        } catch (Throwable) {
            return self::text(503,'Simulated banking is temporarily unavailable. Check your transaction before retrying.');
        }
    }

    private function page(string $pageKind, array $user, array $input, WalletBankingService $service, ?string $error = null, int $status = 200): array
    {
        $owner = (int)$user['id'];
        $transaction = null;
        $attempts = [];
        $page = 1;
        $hasNext = false;
        $banks = [];
        $balance = '0.00';
        if ($pageKind === 'new') {
            $kind = $input['kind'] ?? 'withdrawal';
            if (!is_string($kind) || !in_array($kind,['top_up','withdrawal'],true)) throw new BankingException('Invalid transaction type.');
            if ($kind === 'top_up' && $user['role'] !== 'client') throw new BankingException('Top-up is available only to Clients.',403);
            $input['kind'] = $kind;
            foreach (['amount','bank_code','account_reference','request_key'] as $field) {
                if (!is_string($input[$field] ?? null)) $input[$field] = '';
                $input[$field] = substr($input[$field],0,128);
            }
            $banks = $service->banks();
            $balance = $service->balance($owner);
        } elseif ($pageKind === 'history') {
            $rawPage = $input['page'] ?? '1';
            if (!is_scalar($rawPage) || !preg_match('/\A[1-9][0-9]{0,4}\z/D',(string)$rawPage)) throw new BankingException('Invalid history page.');
            $data = $service->history($owner,(int)$rawPage);
            $attempts = $data['attempts'];
            $page = $data['page'];
            $hasNext = $data['has_next'];
        } else {
            $transaction = $service->find($owner,self::reference($input));
            if ($pageKind === 'review' && $transaction['status'] !== 'pending') return self::redirect('show',$transaction['public_reference']);
        }
        // Keep the same request key when correcting validation errors; do not reuse a different payload after Start succeeded.
        $requestKey = is_string($input['request_key'] ?? null) && preg_match('/\A[0-9a-f]{64}\z/D',$input['request_key']) ? $input['request_key'] : WalletBankingService::requestKey();
        $navigationUser = $user;
        $walletUrl = '?route=/'.$user['role'].'/wallet';
        $logoutToken = Csrf::token('logout');
        $tokens = ['start'=>Csrf::token('banking_start'),'confirm'=>Csrf::token('banking_confirm'),'cancel'=>Csrf::token('banking_cancel'),'topup_confirm'=>Csrf::token('banking_topup_confirm')];
        $passwordRequired = ($transaction['status'] ?? null) === 'pending';
        $passwordError = $passwordRequired ? $error : null;
        $enabled = $bankingEnabled = ($this->settings['enabled'] ?? false) === true;
        $suspended = $bankingSuspended = ($this->settings['suspended'] ?? true) !== false;
        $escape = static fn(mixed $value): string => htmlspecialchars(is_scalar($value) ? (string)$value : '',ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        ob_start();
        try {
            require dirname(__DIR__).'/Views/banking/page.php';
            return ['status'=>$status,'type'=>'text/html; charset=UTF-8','body'=>(string)ob_get_contents()];
        } finally { ob_end_clean(); }
    }

    private static function reference(array $input): string
    {
        $reference = $input['reference'] ?? null;
        if (!is_string($reference) || !preg_match('/\AGH-DEMO-[0-9a-f]{32}\z/D',$reference)) throw new BankingException('Transaction not found.',404);
        return $reference;
    }

    private static function redirect(string $page, string $reference): array
    {
        return ['status'=>303,'type'=>'text/plain; charset=UTF-8','body'=>'','location'=>'?route=/wallet/banking/'.$page.'&reference='.rawurlencode($reference)];
    }

    private static function text(int $status, string $body): array { return ['status'=>$status,'type'=>'text/plain; charset=UTF-8','body'=>$body]; }
}
