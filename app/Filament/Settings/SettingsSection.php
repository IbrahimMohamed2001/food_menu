<?php

namespace App\Filament\Settings;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Notifications\Notification;
use Filament\Pages\Concerns\HasUnsavedDataChangesAlert;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component as SchemaComponent;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * One section of the Settings page (M11): a small form with its own Save button, so each section
 * saves and validates on its own. Core and each module add their sections to SettingsSections, and
 * the page shows the ones the account may use.
 *
 * Leaving the page with unsaved changes in any section asks first, as Filament's edit pages do.
 *
 * @property-read Schema $form
 */
abstract class SettingsSection extends Component implements HasActions, HasSchemas
{
    use HasUnsavedDataChangesAlert;
    use InteractsWithActions;
    use InteractsWithSchemas;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Determine whether the account sees and saves this section.
     */
    abstract public static function canView(User $user): bool;

    /**
     * The section's place on the page, smallest first.
     */
    abstract public static function getSort(): int;

    /**
     * The section's title, also on its tab.
     */
    abstract public static function getHeading(): string;

    /**
     * Says whom the section applies to: only this account, or the whole hotel.
     */
    abstract protected function getDescription(): string;

    /**
     * @return array<SchemaComponent|Field>
     */
    abstract protected function getFields(): array;

    /**
     * The values the form starts with.
     *
     * @return array<string, mixed>
     */
    abstract protected function getCurrentValues(): array;

    /**
     * @param  array<string, mixed>  $values  the validated form state
     */
    abstract protected function saveValues(array $values): void;

    public function mount(): void
    {
        $this->authorizeAccess();

        $this->form->fill($this->getCurrentValues());

        $this->rememberData();
    }

    /**
     * Every later request checks again, so an account whose role changed cannot save.
     */
    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    /**
     * On for the Settings page only, whatever the panel's own setting.
     */
    protected function hasUnsavedDataChangesAlert(): bool
    {
        return true;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([
                    Section::make(static::getHeading())
                        ->description($this->getDescription())
                        ->schema($this->getFields())
                        ->footer([
                            Actions::make([
                                Action::make('save')
                                    ->label('Save')
                                    ->submit('save'),
                            ]),
                        ]),
                ])->livewireSubmitHandler('save'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $this->saveValues($this->form->getState());

        $this->rememberData();

        $this->getSavedNotification()->send();
    }

    protected function getSavedNotification(): Notification
    {
        return Notification::make()->success()->title(sprintf('%s saved', static::getHeading()));
    }

    public function render(): View
    {
        return view('filament.settings.section');
    }

    protected function getUser(): User
    {
        /** @var User $user */
        $user = Filament::auth()->user();

        return $user;
    }

    private function authorizeAccess(): void
    {
        abort_unless(static::canView($this->getUser()), 403);
    }
}
