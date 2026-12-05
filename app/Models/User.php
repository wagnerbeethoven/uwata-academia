<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\RedefinirSenha;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

#[Fillable(['name', 'email', 'password', 'uwata_user_id'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'is_super_admin' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Academia, $this> */
    public function academias(): BelongsToMany
    {
        return $this->belongsToMany(Academia::class, 'academia_usuarios')->withPivot('papel')->withTimestamps();
    }

    /** Primeira tela depois de entrar: o painel interno da equipe do Uwata ou a primeira academia da pessoa. Null sem acesso. */
    public function paginaInicial(): ?string
    {
        if ($this->is_super_admin) {
            return route('admin.academias.index');
        }

        $academia = $this->academias()->orderBy('nome')->first();

        return $academia === null ? null : route('academia.painel.index', $academia);
    }

    /** Equipe do Uwata, dono e gestor mexem com dinheiro e acesso: o autenticador é obrigatório (D23). A recepção ativa se quiser. */
    public function precisaDeSegundoFator(): bool
    {
        if ($this->two_factor_secret !== null) {
            return false;
        }

        return $this->is_super_admin || $this->academias()->wherePivotIn('papel', ['dono', 'gestor'])->exists();
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        Mail::to($this->email)->send(new RedefinirSenha($this->email, $token));
    }
}
