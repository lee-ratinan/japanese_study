<?php

namespace App\Controllers;

use App\Models\ReferenceModel;
use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    protected function userId(): int
    {
        return (int) session('user_id');
    }

    /** The languages the user studies (every language when they never picked), keyed by code. */
    protected function myLanguages(): array
    {
        return (new ReferenceModel())->myLanguages($this->userId());
    }

    /** The language a new word or grammar point starts in: the last one used, if the user still studies it. */
    protected function defaultLang(): string
    {
        $mine = $this->myLanguages();
        $last = (string) session('last_lang');

        return isset($mine[$last]) ? $last : (string) array_key_first($mine);
    }

    /**
     * Languages for a form's language picker: the user's own, plus the item's
     * language when it is one they have hidden (so editing it keeps it).
     */
    protected function pickerLanguages(?string $current): array
    {
        $mine = $this->myLanguages();
        $all = (new ReferenceModel())->languages();
        if ($current !== null && ! isset($mine[$current]) && isset($all[$current])) {
            $mine = array_intersect_key($all, $mine + [$current => true]);
        }

        return $mine;
    }

    /** Drops words in languages the user has hidden from lists of rows grouped by key: [key => [row, ...]]. */
    protected function onlyMine(array $groups): array
    {
        $mine = $this->myLanguages();
        foreach ($groups as $k => $rows) {
            $groups[$k] = array_values(array_filter($rows, static fn ($r) => isset($mine[$r['language_code']])));
        }

        return $groups;
    }

    /** POST value trimmed to a string, or null when empty. */
    protected function postText(string $key): ?string
    {
        $v = trim((string) $this->request->getPost($key));

        return $v === '' ? null : $v;
    }

    /**
     * @param CLIRequest|IncomingRequest $request
     *
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['form', 'url', 'study'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
}
