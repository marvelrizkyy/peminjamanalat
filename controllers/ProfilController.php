<?php
declare(strict_types=1);

final class ProfilController
{
    public static function handleRequest(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            Csrf::requireValidRequest();
            $action = (string) ($_POST['action'] ?? '');
            match ($action) {
                'update_profile' => self::updateProfile(),
                'change_password' => self::changePassword(),
                default => redirect('admin/profil.php'),
            };
        }

        $profile = UserModel::findById((int) Auth::id());
        if (!$profile) {
            Auth::logout(false);
            redirect('login.php');
        }

        render_admin_layout('admin/profil', [
            'pageTitle' => 'Profil Admin',
            'activeMenu' => 'profil',
            'breadcrumbs' => [['label' => 'Profil']],
            'profile' => $profile,
        ]);
    }

    private static function updateProfile(): void
    {
        $id = (int) Auth::id();
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $username = trim((string) ($_POST['username'] ?? ''));
        $noTelp = trim((string) ($_POST['no_telp'] ?? ''));

        $v = new Validator();
        $v->required('nama_lengkap', $nama, 'Nama lengkap')
            ->lengthBetween('nama_lengkap', $nama, 2, 100, 'Nama lengkap')
            ->required('username', $username, 'Username')
            ->username('username', $username)
            ->phone('no_telp', $noTelp);

        if ($v->passes() && UserModel::existsUsername($username, $id)) {
            $v->addError('username', 'Username sudah digunakan oleh akun lain.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/profil.php');
        }

        try {
            UserModel::updateProfile($id, $nama, $username, $noTelp);
            Auth::refreshFromDatabase();
            LogService::record($id, 'EDIT PROFIL', "Admin memperbarui profil ({$username})");
            Flash::add('success', 'Profil Anda berhasil diperbarui.');
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal memperbarui profil.'));
        }

        redirect('admin/profil.php');
    }

    private static function changePassword(): void
    {
        $id = (int) Auth::id();
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $v = new Validator();
        $v->required('current_password', $current, 'Password lama')
            ->required('new_password', $new, 'Password baru')
            ->lengthBetween('new_password', $new, 8, 72, 'Password baru');

        if (!hash_equals($new, $confirm)) {
            $v->addError('confirm_password', 'Konfirmasi password baru tidak cocok.');
        }

        if (!$v->passes()) {
            Flash::add('error', (string) $v->firstError());
            redirect('admin/profil.php');
        }

        try {
            $res = UserModel::verifyAndChangePassword($id, $current, $new);
            if ($res['ok']) {
                LogService::record($id, 'UBAH PASSWORD', 'Admin mengubah password akun');
                Flash::add('success', $res['message']);
            } else {
                Flash::add('error', $res['message']);
            }
        } catch (Throwable $e) {
            Flash::add('error', Database::friendlyError($e, 'Gagal mengubah password.'));
        }

        redirect('admin/profil.php');
    }
}
