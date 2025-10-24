<?php
require_once 'admin/config/dbcon.php';
session_start();

// Require login
if (!isset($_SESSION['user_id'])) {
    header('Location: homepage.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// AJAX: photo-only upload handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax']) && isset($_FILES['photo'])) {
    $resp = ['success' => false, 'message' => '', 'photoData' => ''];
    try {
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('No file uploaded or upload error.');
        }

        // Validate image type and size (max 2MB)
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
        $mime = mime_content_type($_FILES['photo']['tmp_name']);
        if (!isset($allowed[$mime])) {
            throw new Exception('Invalid image type. Please upload JPG, PNG, or GIF.');
        }
        if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            throw new Exception('Image too large. Max 2 MB.');
        }

        $photo = file_get_contents($_FILES['photo']['tmp_name']);
        $sql = 'UPDATE users SET Photo = ? WHERE Id = ?';
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $photo, $user_id);
        if (!$stmt->execute()) {
            throw new Exception('Failed to update photo.');
        }
        $_SESSION['photo'] = $photo; // refresh header avatar
        $resp['success'] = true;
        $resp['photoData'] = base64_encode($photo);
        $resp['message'] = 'Profile photo updated.';
    } catch (Throwable $e) {
        $resp['message'] = $e->getMessage();
    }
    header('Content-Type: application/json');
    echo json_encode($resp);
    exit;
}

// Optional user profile columns detection
function user_has_column(mysqli $conn, string $column): bool {
    try {
        $col = $conn->real_escape_string($column);
        $sql = "SHOW COLUMNS FROM `users` LIKE '" . $col . "'";
        if ($res = $conn->query($sql)) {
            $row = $res->fetch_assoc();
            $res->free();
            return (bool)$row;
        }
        return false;
    } catch (Throwable $e) { return false; }
}

$HAS_FIRST = user_has_column($conn, 'first_name');
$HAS_LAST = user_has_column($conn, 'last_name');
$HAS_STREET = user_has_column($conn, 'street');
$HAS_APARTMENT = user_has_column($conn, 'apartment');
$HAS_CITY = user_has_column($conn, 'city');
$HAS_PROVINCE = user_has_column($conn, 'province');
$HAS_POSTAL = user_has_column($conn, 'postal');
// Optional additional fields
$HAS_BARANGAY = user_has_column($conn, 'barangay');
$HAS_ADDRESS = user_has_column($conn, 'address');
$HAS_CONTACT = user_has_column($conn, 'contact');
// Back-compat: if old single billing_address column exists, we still allow it, but UI will use structured fields
$HAS_BILLING = user_has_column($conn, 'billing_address');

// Initial user load (include optional columns if present)
$selectCols = ['Id','DisplayName','Username','Email','Photo'];
if ($HAS_FIRST) $selectCols[] = 'first_name';
if ($HAS_LAST) $selectCols[] = 'last_name';
if ($HAS_STREET) $selectCols[] = 'street';
if ($HAS_APARTMENT) $selectCols[] = 'apartment';
if ($HAS_CITY) $selectCols[] = 'city';
if ($HAS_PROVINCE) $selectCols[] = 'province';
if ($HAS_POSTAL) $selectCols[] = 'postal';
if ($HAS_BARANGAY) $selectCols[] = 'barangay';
if ($HAS_ADDRESS) $selectCols[] = 'address';
if ($HAS_CONTACT) $selectCols[] = 'contact';
if ($HAS_BILLING) $selectCols[] = 'billing_address';
$selectUserSql = 'SELECT ' . implode(', ', $selectCols) . ' FROM users WHERE Id = ? LIMIT 1';
$stmt = $conn->prepare($selectUserSql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];

// Attempt to load external address from websys.users and map to our UI fields
try {
    if ($sys = $conn->prepare('SELECT unit, street, barangay, city, province, postal FROM websys.users WHERE Id = ? LIMIT 1')) {
        $sys->bind_param('i', $user_id);
        if ($sys->execute()) {
            $sysRow = $sys->get_result()->fetch_assoc();
            if ($sysRow) {
                // Override local fields for display with external values when present
                if (!empty($sysRow['unit'])) $user['apartment'] = $sysRow['unit'];
                if (!empty($sysRow['street'])) $user['street'] = $sysRow['street'];
                if (!empty($sysRow['barangay'])) $user['barangay'] = $sysRow['barangay'];
                if (!empty($sysRow['city'])) $user['city'] = $sysRow['city'];
                if (!empty($sysRow['province'])) $user['province'] = $sysRow['province'];
                if (!empty($sysRow['postal'])) $user['postal'] = $sysRow['postal'];
            }
        }
        $sys->close();
    }
} catch (Throwable $e) { /* ignore if external schema not available */ }

// Flash messages (POST-Redirect-GET)
$success_message = $_SESSION['flash_success'] ?? '';
$error_message = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Handle updates separately for "profile" and "account" sections
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['ajax'])) {
    $section = $_POST['section'] ?? '';
    try {
        if ($section === 'account') {
            $displayName = trim($_POST['displayName'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');
            $confirmPassword = trim($_POST['confirmPassword'] ?? '');

            if ($displayName === '' || $username === '') {
                throw new Exception('Display name and username are required.');
            }

            if (isset($user['Username']) && strcasecmp((string)$user['Username'], $username) !== 0) {
                $chk = $conn->prepare('SELECT Id FROM users WHERE Username = ? AND Id <> ? LIMIT 1');
                $chk->bind_param('si', $username, $user_id);
                $chk->execute();
                if ($chk->get_result()->fetch_assoc()) {
                    throw new Exception('Username is already taken.');
                }
            }

            if ($password !== '') {
                if ($password !== $confirmPassword) {
                    throw new Exception('Passwords do not match.');
                }
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $q = 'UPDATE users SET DisplayName = ?, Username = ?, Password = ? WHERE Id = ?';
                $s = $conn->prepare($q);
                $s->bind_param('sssi', $displayName, $username, $hashed, $user_id);
            } else {
                $q = 'UPDATE users SET DisplayName = ?, Username = ? WHERE Id = ?';
                $s = $conn->prepare($q);
                $s->bind_param('ssi', $displayName, $username, $user_id);
            }

            if (!$s->execute()) throw new Exception('Failed to update account details.');
            $_SESSION['DisplayName'] = $displayName;
            $_SESSION['flash_success'] = 'Account updated successfully!';
        } elseif ($section === 'profile') {
            $first = trim($_POST['first_name'] ?? '');
            $last = trim($_POST['last_name'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $apartment = trim($_POST['apartment'] ?? ''); // maps to external 'unit'
            $barangay = trim($_POST['barangay'] ?? '');
            $city = trim($_POST['city'] ?? '');
            $province = trim($_POST['province'] ?? '');
            $postal = trim($_POST['postal'] ?? '');
            $contact = trim($_POST['contact'] ?? '');

            $set = [];$params=[];$types='';
            if ($HAS_FIRST) { $set[]='first_name = ?'; $params[]=$first; $types.='s'; }
            if ($HAS_LAST) { $set[]='last_name = ?'; $params[]=$last; $types.='s'; }
            if ($HAS_STREET) { $set[]='street = ?'; $params[]=$street; $types.='s'; }
            // Do not update local users.apartment; we map this to websys.users.unit instead
            if ($HAS_BARANGAY) { $set[]='barangay = ?'; $params[]=$barangay; $types.='s'; }
            if ($HAS_CITY) { $set[]='city = ?'; $params[]=$city; $types.='s'; }
            if ($HAS_PROVINCE) { $set[]='province = ?'; $params[]=$province; $types.='s'; }
            if ($HAS_POSTAL) { $set[]='postal = ?'; $params[]=$postal; $types.='s'; }
            if ($HAS_CONTACT) { $set[]='contact = ?'; $params[]=$contact; $types.='s'; }
            // Do not write combined address to users.address anymore; using websys.users as source of truth.

            $extError = false;
            // Also push address details to external schema websys.users (unit, street, barangay, city, province, postal)
            try {
                if ($ext = $conn->prepare('UPDATE websys.users SET unit = ?, street = ?, barangay = ?, city = ?, province = ?, postal = ? WHERE Id = ?')) {
                    $ext->bind_param('ssssssi', $apartment, $street, $barangay, $city, $province, $postal, $user_id);
                    $ext->execute();
                    $ext->close();
                }
            } catch (Throwable $e) {
                $extError = true; // Non-blocking notice
            }
            if (!empty($set)) {
                $q = 'UPDATE users SET '.implode(', ', $set).' WHERE Id = ?';
                $params[] = $user_id; $types.='i';
                $s = $conn->prepare($q);
                $s->bind_param($types, ...$params);
                if (!$s->execute()) throw new Exception('Failed to update profile details.');
            }

            // Optional photo via normal submit
            if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
                $mime = mime_content_type($_FILES['photo']['tmp_name']);
                if (in_array($mime, ['image/jpeg','image/png','image/gif'], true)) {
                    if ($_FILES['photo']['size'] <= 2 * 1024 * 1024) {
                        $photo = file_get_contents($_FILES['photo']['tmp_name']);
                        $ps = $conn->prepare('UPDATE users SET Photo = ? WHERE Id = ?');
                        $ps->bind_param('si', $photo, $user_id);
                        $ps->execute();
                        $_SESSION['photo'] = $photo;
                    } else throw new Exception('Image too large. Max 2 MB.');
                } else throw new Exception('Invalid image type. Please upload JPG, PNG, or GIF.');
            }

            $msg = 'Profile details updated!';
            if ($extError) $msg .= ' (Note: external address not updated)';
            $_SESSION['flash_success'] = $msg;
        }

        // Redirect to avoid form resubmission
        header('Location: profile.php');
        exit;
    } catch (Throwable $e) {
        $_SESSION['flash_error'] = $e->getMessage();
        header('Location: profile.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>My Profile</title>
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <link href="IMG2/navicon.png" rel="icon">

    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&family=Oswald:wght@600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.4.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="lib/animate/animate.min.css" rel="stylesheet">
    <link href="lib/owlcarousel/assets/owl.carousel.min.css" rel="stylesheet">
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        body { background: #ffffff; }
        .profile-wrapper { max-width: 920px; margin: 0 auto; }
        .avatar { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; background: #f3f3f3; }
        .card { border-radius: 14px; }
        .form-control { border-radius: 10px; }
        .btn-rounded { border-radius: 10px; }
        .avatar-btn { position: absolute; bottom: 0; right: 0; transform: translate(25%, 25%); }
    </style>
</head>
<body>
    <?php include 'components/header.php'; ?>

    <div class="container py-5 profile-wrapper">
        <div class="row g-4">
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center gap-3 mb-4 position-relative">
                            <div class="position-relative">
                                <?php if (!empty($user['Photo'])): ?>
                                    <img id="profileAvatar" class="avatar" src="data:image/jpeg;base64,<?= base64_encode($user['Photo']) ?>" alt="Avatar">
                                <?php else: ?>
                                    <img id="profileAvatar" class="avatar" src="IMG2/navicon.png" alt="Avatar">
                                <?php endif; ?>
                                <label id="avatarBtn" class="btn btn-sm btn-primary rounded-circle avatar-btn d-none" title="Change photo">
                                    <i class="fas fa-camera"></i>
                                    <input type="file" id="avatarInput" accept="image/*" hidden>
                                </label>
                            </div>
                            <div>
                                <h3 class="mb-0"><?= htmlspecialchars($user['DisplayName'] ?? 'My Profile') ?></h3>
                                <div class="text-muted">@<?= htmlspecialchars($user['Username'] ?? '') ?></div>
                                <div class="text-muted small"><?= htmlspecialchars($user['Email'] ?? '') ?></div>
                            </div>
                        </div>

                        <?php /* Alerts moved to SweetAlert2 modal below */ ?>

                        <!-- Tabs for Profile and Account -->
                        <ul class="nav nav-tabs" id="profileTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="tab-profile" data-bs-toggle="tab" data-bs-target="#tab-pane-profile" type="button" role="tab" aria-controls="tab-pane-profile" aria-selected="true">Profile</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="tab-account" data-bs-toggle="tab" data-bs-target="#tab-pane-account" type="button" role="tab" aria-controls="tab-pane-account" aria-selected="false">Account</button>
                            </li>
                        </ul>
                        <div class="tab-content pt-3">
                            <!-- Profile Tab -->
                            <div class="tab-pane fade show active" id="tab-pane-profile" role="tabpanel" aria-labelledby="tab-profile">
                                <div class="d-flex justify-content-end mb-2 gap-2">
                                    <button class="btn btn-outline-primary btn-sm" id="btnEditProfile" type="button">Edit Profile</button>
                                    <button class="btn btn-primary btn-sm d-none" id="btnSaveProfile" type="button">Save</button>
                                    <button class="btn btn-secondary btn-sm d-none" id="btnCancelProfile" type="button">Cancel</button>
                                </div>
                                <form id="formProfile" action="profile.php" method="post" enctype="multipart/form-data" class="row g-3">
                                    <input type="hidden" name="section" value="profile">
                                    <div class="col-md-6">
                                        <label class="form-label">First Name</label>
                                        <input type="text" class="form-control" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Last Name</label>
                                        <input type="text" class="form-control" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Street Address</label>
                                        <input type="text" class="form-control" name="street" placeholder="Street Address" value="<?= htmlspecialchars($user['street'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Unit / Apartment / Suite / Building (optional)</label>
                                        <input type="text" class="form-control" name="apartment" placeholder="Unit / Apartment / Suite / Building (optional)" value="<?= htmlspecialchars($user['apartment'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Barangay</label>
                                        <input type="text" class="form-control" name="barangay" placeholder="Barangay" value="<?= htmlspecialchars($user['barangay'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">City</label>
                                        <input type="text" class="form-control" name="city" placeholder="City" value="<?= htmlspecialchars($user['city'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">State / Province</label>
                                        <input type="text" class="form-control" name="province" placeholder="State / Province" value="<?= htmlspecialchars($user['province'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Postal Code</label>
                                        <input type="text" class="form-control" name="postal" placeholder="Postal Code" value="<?= htmlspecialchars($user['postal'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Contact Number</label>
                                        <input type="tel" class="form-control" name="contact" placeholder="Contact Number" value="<?= htmlspecialchars($user['contact'] ?? '') ?>" disabled>
                                    </div>
                                    <input type="file" name="photo" id="photoSubmitInput" accept="image/*" class="d-none">
                                </form>
                            </div>

                            <!-- Account Tab -->
                            <div class="tab-pane fade" id="tab-pane-account" role="tabpanel" aria-labelledby="tab-account">
                                <div class="d-flex justify-content-end mb-2 gap-2">
                                    <button class="btn btn-outline-primary btn-sm" id="btnEditAccount" type="button">Edit Account</button>
                                    <button class="btn btn-primary btn-sm d-none" id="btnSaveAccount" type="button">Save</button>
                                    <button class="btn btn-secondary btn-sm d-none" id="btnCancelAccount" type="button">Cancel</button>
                                </div>
                                <form id="formAccount" action="profile.php" method="post" class="row g-3">
                                    <input type="hidden" name="section" value="account">
                                    <div class="col-md-6">
                                        <label class="form-label">Display Name</label>
                                        <input type="text" class="form-control" name="displayName" value="<?= htmlspecialchars($user['DisplayName'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Username</label>
                                        <input type="text" class="form-control" name="username" value="<?= htmlspecialchars($user['Username'] ?? '') ?>" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">New Password</label>
                                        <input type="password" class="form-control" name="password" placeholder="Leave blank to keep current" disabled>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" name="confirmPassword" placeholder="Retype new password" disabled>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="d-flex justify-content-start mt-3">
                            <a href="index.php" class="btn btn-outline-secondary btn-rounded">Back to Home</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // SweetAlert2 feedback for server messages
        const serverSuccess = <?= json_encode($success_message, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
        const serverError = <?= json_encode($error_message, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
        if (serverSuccess) {
            Swal.fire({ icon: 'success', title: 'Success', text: serverSuccess, confirmButtonText: 'OK' });
        } else if (serverError) {
            Swal.fire({ icon: 'error', title: 'Error', text: serverError, confirmButtonText: 'OK' });
        }

        // Utilities to enable/disable forms
        function toggleForm(formId, editing) {
            const form = document.getElementById(formId);
            if (!form) return;
            [...form.querySelectorAll('input, textarea, select')].forEach(el => {
                if (el.type === 'hidden') return;
                el.disabled = !editing;
            });
        }

        // Leave-page caution only while in edit mode
        let isSubmitting = false;
        let suppressUnloadWarning = false;
        function beforeUnloadHandler(e) {
            // Show native confirm only when editing and not saving/canceling
            if ((profileEditing || accountEditing) && !isSubmitting && !suppressUnloadWarning) {
                e.preventDefault();
                e.returnValue = '';
                return '';
            }
        }
        function enableUnloadWarning() {
            window.addEventListener('beforeunload', beforeUnloadHandler);
        }
        function disableUnloadWarning() {
            window.removeEventListener('beforeunload', beforeUnloadHandler);
        }

        // Profile tab edit controls
        const btnEditProfile = document.getElementById('btnEditProfile');
        const btnSaveProfile = document.getElementById('btnSaveProfile');
        const btnCancelProfile = document.getElementById('btnCancelProfile');
        const avatarBtn = document.getElementById('avatarBtn');
        let profileEditing = false;

        btnEditProfile?.addEventListener('click', () => {
            profileEditing = true;
            toggleForm('formProfile', true);
            btnEditProfile.classList.add('d-none');
            btnSaveProfile.classList.remove('d-none');
            btnCancelProfile.classList.remove('d-none');
            avatarBtn?.classList.remove('d-none');
            enableUnloadWarning();
        });
        btnCancelProfile?.addEventListener('click', () => {
            suppressUnloadWarning = true;
            disableUnloadWarning();
            window.location.reload();
        });
        btnSaveProfile?.addEventListener('click', () => {
            isSubmitting = true;
            disableUnloadWarning();
            document.getElementById('formProfile')?.submit();
        });

        // Account tab edit controls
        const btnEditAccount = document.getElementById('btnEditAccount');
        const btnSaveAccount = document.getElementById('btnSaveAccount');
        const btnCancelAccount = document.getElementById('btnCancelAccount');
        let accountEditing = false;
        btnEditAccount?.addEventListener('click', () => {
            accountEditing = true;
            toggleForm('formAccount', true);
            btnEditAccount.classList.add('d-none');
            btnSaveAccount.classList.remove('d-none');
            btnCancelAccount.classList.remove('d-none');
            enableUnloadWarning();
        });
        btnCancelAccount?.addEventListener('click', () => {
            suppressUnloadWarning = true;
            disableUnloadWarning();
            window.location.reload();
        });
        btnSaveAccount?.addEventListener('click', () => {
            isSubmitting = true;
            disableUnloadWarning();
            document.getElementById('formAccount')?.submit();
        });

        // AJAX avatar upload (only while editing profile)
        const input = document.getElementById('avatarInput');
        input?.addEventListener('change', async (e) => {
            if (!profileEditing) return;
            const file = e.target.files?.[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('photo', file);
            formData.append('ajax', '1');
            try {
                const res = await fetch('profile.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    const img = document.getElementById('profileAvatar');
                    if (img) img.src = `data:image/jpeg;base64,${data.photoData}`;
                    const headerPic = document.querySelector('.navbar img.rounded-circle');
                    if (headerPic) headerPic.src = `data:image/jpeg;base64,${data.photoData}`;
                    Swal.fire({ icon: 'success', title: 'Updated', text: data.message || 'Profile photo updated.', timer: 1500, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: 'Upload failed', text: data.message || 'Upload failed.' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'Upload failed', text: 'Unexpected error occurred.' });
            } finally {
                e.target.value = '';
            }
        });
    </script>

    <!-- Core JS (match site) -->
    <script src="lib/wow/wow.min.js"></script>
    <script src="lib/easing/easing.min.js"></script>
    <script src="lib/waypoints/waypoints.min.js"></script>
    <script src="lib/owlcarousel/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>
