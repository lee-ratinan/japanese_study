<?php

namespace App\Controllers;

use App\Models\ReferenceModel;
use App\Models\ReviewModel;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use GdImage;

/**
 * Display name and profile picture.
 *
 * The browser crops and converts the picked photo (JPG, PNG or HEIC) to a
 * 600×600 WebP before upload. The server still decodes and re-encodes every
 * upload with GD, so what is stored is always a clean 600×600 WebP even if the
 * browser could not make WebP itself (older Safari sends PNG) or JS was off.
 */
class Profile extends BaseController
{
    private const SIZE = 600;
    private const QUALITY = 85;
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const FILE_PATTERN = '/^\d+-[a-f0-9]{16}\.webp$/';

    public function index()
    {
        $user = (new UserModel())->find($this->userId());
        $ref = new ReferenceModel();

        return view('profile', [
            'user'      => $user,
            'languages' => $ref->languages(),
            'mine'      => array_keys($ref->myLanguages($this->userId())),
            'counts'    => (new ReviewModel())->wordCounts($this->userId()),
        ]);
    }

    public function update()
    {
        $rules = ['display_name' => 'required|max_length[100]'];
        $messages = ['display_name' => [
            'required'   => 'Enter a display name.',
            'max_length' => 'The display name can be at most 100 characters.',
        ]];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $ref = new ReferenceModel();
        $langs = array_intersect(array_keys($ref->languages()), (array) $this->request->getPost('languages'));
        if (! $langs) {
            return redirect()->back()->withInput()->with('error', 'Pick at least one language.');
        }

        $model = new UserModel();
        $user = $model->find($this->userId());
        $data = ['display_name' => trim((string) $this->request->getPost('display_name'))];

        $file = $this->request->getFile('avatar');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $result = $this->saveAvatar($file);
            if (isset($result['error'])) {
                return redirect()->back()->withInput()->with('error', $result['error']);
            }
            $data['avatar'] = $result['file'];
        } elseif ($this->request->getPost('remove_avatar')) {
            $data['avatar'] = null;
        }

        $model->update($user['id'], $data);
        $ref->setMyLanguages((int) $user['id'], $langs);
        if (array_key_exists('avatar', $data) && $user['avatar'] && $user['avatar'] !== $data['avatar']) {
            $this->deleteAvatarFile($user['avatar']);
        }
        session()->set(['display_name' => $data['display_name'], 'avatar' => $data['avatar'] ?? $user['avatar']]);

        return redirect()->to('/profile')->with('message', 'Your profile was saved.');
    }

    /** Streams a stored picture. File names are random and change on each upload, so cache hard. */
    public function avatar(string $file)
    {
        $path = self::dir() . $file;
        if (! preg_match(self::FILE_PATTERN, $file) || ! is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'image/webp')
            ->setHeader('Cache-Control', 'private, max-age=31536000, immutable')
            ->setBody(file_get_contents($path));
    }

    /** @return array{file: string}|array{error: string} */
    private function saveAvatar($file): array
    {
        if (! $file->isValid()) {
            return ['error' => $file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE
                ? 'That picture is too large to upload.'
                : 'The picture could not be uploaded. Please try again.'];
        }
        if ($file->getSize() > self::MAX_BYTES) {
            return ['error' => 'That picture is too large to upload.'];
        }

        $tmp = $file->getTempName();
        $info = @getimagesize($tmp);
        $src = match ($info[2] ?? null) {
            IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
            IMAGETYPE_PNG  => @imagecreatefrompng($tmp),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            default        => false,
        };
        if (! $src) {
            return ['error' => 'Choose a JPG, PNG or HEIC picture. (HEIC needs JavaScript turned on.)'];
        }
        if (($info[2] ?? null) === IMAGETYPE_JPEG) {
            $src = $this->applyExifOrientation($src, $tmp);
        }

        $out = $this->squareCrop($src);
        $dir = self::dir();
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return ['error' => 'The picture could not be saved.'];
        }
        $name = $this->userId() . '-' . bin2hex(random_bytes(8)) . '.webp';
        $ok = imagewebp($out, $dir . $name, self::QUALITY);
        if (! $ok) {
            return ['error' => 'The picture could not be saved.'];
        }

        return ['file' => $name];
    }

    /** Centre-crops to a square and scales to SIZE×SIZE. */
    private function squareCrop(GdImage $src): GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $side = min($w, $h);
        $out = imagecreatetruecolor(self::SIZE, self::SIZE);
        // flatten transparency onto white
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), self::SIZE, self::SIZE, $side, $side);

        return $out;
    }

    private function applyExifOrientation(GdImage $img, string $path): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        if (in_array($o, [2, 4, 5, 7], true)) {
            imageflip($img, IMG_FLIP_HORIZONTAL);
        }
        $angle = match ($o) {
            3, 4    => 180,
            5, 6    => -90,
            7, 8    => 90,
            default => 0,
        };

        return $angle ? imagerotate($img, $angle, 0) : $img;
    }

    private function deleteAvatarFile(string $file): void
    {
        if (preg_match(self::FILE_PATTERN, $file) && is_file(self::dir() . $file)) {
            @unlink(self::dir() . $file);
        }
    }

    private static function dir(): string
    {
        return WRITEPATH . 'uploads/avatars/';
    }
}
