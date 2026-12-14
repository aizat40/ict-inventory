<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use App\Models\Device;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        DB::transaction(function (): void {
            $account = Auth::user()->newQuery()->lockForUpdate()->findOrFail(Auth::id());
            abort_if($account->role === 'super_admin', 403);
            if ($account->createdProjects()->withTrashed()->exists()) {
                throw ValidationException::withMessages(['password' => 'This account has project registration records and cannot be deleted.']);
            }
            if (Device::withTrashed()->where('created_by', $account->id)->exists()) {
                throw ValidationException::withMessages(['password' => 'This account has device registration records and cannot be deleted.']);
            }
            if (DB::table('user_project_access')->where('user_id', $account->id)->orWhere('assigned_by', $account->id)->exists()) {
                throw ValidationException::withMessages(['password' => 'This account has project access records and cannot be deleted.']);
            }
            $account->delete();
        });
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Are you sure you want to delete your account?') }}</flux:heading>

            <flux:subheading>
                {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Password')" type="password" viewable />

        <div class="flex justify-end space-x-2 rtl:space-x-reverse">
            <flux:modal.close>
                <flux:button variant="filled">{{ __('Cancel') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" data-test="confirm-delete-user-button">
                {{ __('Delete account') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
