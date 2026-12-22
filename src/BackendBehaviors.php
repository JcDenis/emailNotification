<?php

declare(strict_types=1);

namespace Dotclear\Plugin\emailNotification;

use Dotclear\App;
use Dotclear\Database\Cursor;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Img;
use Dotclear\Helper\Html\Form\Input;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Note;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Html;
use Dotclear\Helper\Text;
use Dotclear\Interface\Core\BlogSettingsInterface;
use Exception;

/**
 * @brief       emailNotification backend behaviors.
 * @ingroup     emailNotification
 *
 * @author      Olivier Meunier (author)
 * @author      Jean-Christian Denis (latest)
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class BackendBehaviors
{
    public static function preferencesForm(): void
    {
        echo (new Fieldset())
            ->id(My::id() . '_prefs')
            ->legend(new Legend((new Img(My::icons()[0]))->class('icon-small')->render() . ' ' . My::name()))
            ->fields([
                self::formForm(My::getUserMode((string) App::auth()->userID())),
            ])->render();
    }

    public static function userForm(?MetaRecord $rs): void
    {
        echo self::formForm(is_null($rs) || $rs->isEmpty() ? '0' : My::getUserMode($rs->strField('user_id')))->render();
    }

    public static function formForm(?string $option): Para
    {
        return (new Para())->items([
            (new Label(__('Notify new comments by email:')))->for(My::id()),
            (new Select(My::id()))->default($option ?? '0')->items([
                __('Never')       => '0',
                __('My entries')  => 'mine',
                __('All entries') => 'all',
            ]),
        ]);
    }

    /**
     * Blog settings form.
     */
    public static function blogPreferencesForm(BlogSettingsInterface $blog_settings): void
    {
        echo (new Fieldset(My::id() . '_params'))
            ->legend(new Legend((new Img(My::icons()[0]))->class('icon-small')->render() . ' ' . My::name()))
            ->fields([
                (new Para())->items([
                    (new Input(My::id() . My::SMTP_ACCOUNT))
                        ->size(50)
                        ->maxlength(255)
                        ->value(Html::escapeHTML($blog_settings->get(My::id())->getStr(My::SMTP_ACCOUNT, false)))
                        ->label(new Label(__('SMTP account (optional):'), Label::OUTSIDE_LABEL_BEFORE)),
                ]),
                (new Note())
                    ->class('form-note')
                    ->text(__('E-mail address used as the sender of notifications. Leave empty to use the address of each recipient.')),
            ])
            ->render();
    }

    /**
     * Save blog settings.
     */
    public static function updateBlogSettings(BlogSettingsInterface $blog_settings): void
    {
        if (!isset($_POST[My::id() . My::SMTP_ACCOUNT]) || !is_string($_POST[My::id() . My::SMTP_ACCOUNT])) {
            return;
        }

        $account = trim($_POST[My::id() . My::SMTP_ACCOUNT]);
        if ($account !== '' && !Text::isEmail($account)) {
            throw new Exception(__('SMTP account must be a valid e-mail address'));
        }

        $blog_settings->get(My::id())->put(
            My::SMTP_ACCOUNT,
            $account,
            App::blogWorkspace()::NS_STRING,
            'E-mail account used to send notifications'
        );
    }

    /**
     * Save user notification mode (after user creation, user update or preferences update).
     */
    public static function updateUser(Cursor $cur, string $user_id = ''): void
    {
        if (isset($_POST[My::id()]) && is_string($_POST[My::id()])) {
            My::setUserMode($user_id, $_POST[My::id()]);
        }
    }
}
