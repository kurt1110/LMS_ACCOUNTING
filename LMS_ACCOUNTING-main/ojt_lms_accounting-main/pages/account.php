<?php
requireAuth($pdo);

$accountStmt = $pdo->prepare("
    SELECT full_name, email, profile_picture
    FROM users
    WHERE id = ?
    LIMIT 1
");
$accountStmt->execute([(int)$_SESSION['user_id']]);
$account = $accountStmt->fetch();

if (!$account) {
    http_response_code(404);
    die('Account not found.');
}

require_once __DIR__ . '/../includes/header.php';
$initial = strtoupper(substr((string)$account['full_name'], 0, 1));
?>

<div class="account-page">
    <header class="account-heading">
        <span class="account-mark" aria-hidden="true">A</span>
        <div>
            <p class="account-eyebrow">Your account</p>
            <h1>Account Settings</h1>
            <p class="account-intro">Manage your personal information and profile picture.</p>
        </div>
    </header>

    <section class="card account-card" aria-labelledby="account-profile-heading">
        <div class="account-section-heading">
            <div>
                <h2 id="account-profile-heading">Personal information</h2>
                <p>Changes apply only to your account.</p>
            </div>
        </div>

        <form method="POST" action="portal.php?action=account_update" enctype="multipart/form-data" class="account-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="account-photo-field">
                <label class="account-photo-picker" for="profile_picture">
                    <span class="account-photo-preview" id="profile-picture-preview">
                        <?php if (!empty($account['profile_picture'])): ?>
                            <img src="<?= e($account['profile_picture']) ?>" alt="">
                        <?php else: ?>
                            <span><?= e($initial) ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="account-photo-picker-hint">Change photo</span>
                    <input
                        id="profile_picture"
                        class="account-file-input"
                        type="file"
                        name="profile_picture"
                        accept="image/jpeg,image/png,image/webp"
                    >
                </label>
                <div class="account-photo-input">
                    
                </div>
            </div>

            <div class="account-fields">
                <div class="account-field">
                    <label for="full_name">Full name</label>
                    <input
                        id="full_name"
                        type="text"
                        name="full_name"
                        value="<?= e($account['full_name']) ?>"
                        maxlength="100"
                        autocomplete="name"
                        required
                    >
                </div>
                <div class="account-field">
                    <label for="email">Email address</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        value="<?= e($account['email']) ?>"
                        maxlength="120"
                        autocomplete="email"
                        required
                    >
                </div>
                <div class="account-field">
                    <label for="role">Role</label>
                    <input id="role" type="text" value="<?= e($_SESSION['role_name'] ?? '') ?>" readonly>
                    <small>Contact your administrator if your role needs to change.</small>
                </div>
            </div>

            <div class="account-actions">
                <button type="submit">Save Changes</button>
            </div>
        </form>
    </section>

    <section class="card account-card" aria-labelledby="account-password-heading">
        <div class="account-section-heading">
            <div>
                <h2 id="account-password-heading">Change password</h2>
                <p>Verify your current password before choosing a new one.</p>
            </div>
        </div>

        <form method="POST" action="portal.php?action=account_password_update" class="account-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="account-password-fields">
                <div class="account-field">
                    <label for="current_password">Current password</label>
                    <div class="account-password-input">
                        <input
                            id="current_password"
                            type="password"
                            name="current_password"
                            autocomplete="current-password"
                            required
                        >
                        <button class="password-visibility-toggle" type="button" aria-label="Show current password" aria-pressed="false" aria-controls="current_password" data-password-label="current password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path class="eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle class="eye-open" cx="12" cy="12" r="3"></circle>
                                <path class="eye-closed" d="M3 3l18 18M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.2 4.1M6.2 6.2C3.5 8.2 2 12 2 12s3.6 7 10 7c1.5 0 2.8-.4 4-1"></path>
                                <path class="eye-closed" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="account-field">
                    <label for="new_password">New password</label>
                    <div class="account-password-input">
                        <input
                            id="new_password"
                            type="password"
                            name="new_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        <button class="password-visibility-toggle" type="button" aria-label="Show new password" aria-pressed="false" aria-controls="new_password" data-password-label="new password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path class="eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle class="eye-open" cx="12" cy="12" r="3"></circle>
                                <path class="eye-closed" d="M3 3l18 18M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.2 4.1M6.2 6.2C3.5 8.2 2 12 2 12s3.6 7 10 7c1.5 0 2.8-.4 4-1"></path>
                                <path class="eye-closed" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                            </svg>
                        </button>
                    </div>
                    <small>At least 8 characters, including a letter, a number, and a special character.</small>
                </div>
                <div class="account-field">
                    <label for="confirm_password">Confirm new password</label>
                    <div class="account-password-input">
                        <input
                            id="confirm_password"
                            type="password"
                            name="confirm_password"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        <button class="password-visibility-toggle" type="button" aria-label="Show confirmation password" aria-pressed="false" aria-controls="confirm_password" data-password-label="confirmation password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path class="eye-open" d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"></path>
                                <circle class="eye-open" cx="12" cy="12" r="3"></circle>
                                <path class="eye-closed" d="M3 3l18 18M10.6 5.2A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a15.7 15.7 0 0 1-3.2 4.1M6.2 6.2C3.5 8.2 2 12 2 12s3.6 7 10 7c1.5 0 2.8-.4 4-1"></path>
                                <path class="eye-closed" d="M9.9 9.9a3 3 0 0 0 4.2 4.2"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="account-actions">
                <button type="submit">Change Password</button>
            </div>
        </form>
    </section>
</div>

<script>
    const profilePictureInput = document.getElementById('profile_picture');
    const profilePicturePreview = document.getElementById('profile-picture-preview');
    let profilePicturePreviewUrl = null;

    // Display a local preview when the user selects a valid profile image.
    profilePictureInput.addEventListener('change', () => {
        const file = profilePictureInput.files[0];
        if (!file || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            return;
        }

        if (profilePicturePreviewUrl) {
            URL.revokeObjectURL(profilePicturePreviewUrl);
        }
        const previewUrl = URL.createObjectURL(file);
        profilePicturePreviewUrl = previewUrl;

        let previewImage = profilePicturePreview.querySelector('img');
        if (!previewImage) {
            previewImage = document.createElement('img');
            previewImage.alt = 'Profile picture preview';
            profilePicturePreview.replaceChildren(previewImage);
        }
        // Release the temporary preview URL once the image has loaded.
        previewImage.onload = () => {
            URL.revokeObjectURL(previewUrl);
            if (profilePicturePreviewUrl === previewUrl) {
                profilePicturePreviewUrl = null;
            }
        };
        // Release the temporary preview URL if the image cannot be loaded.
        previewImage.onerror = () => {
            URL.revokeObjectURL(previewUrl);
            if (profilePicturePreviewUrl === previewUrl) {
                profilePicturePreviewUrl = null;
            }
        };
        previewImage.src = previewUrl;
    });

    // Attach visibility controls to each password field's toggle button.
    document.querySelectorAll('.password-visibility-toggle').forEach((button) => {
        // Show or hide the password field associated with the clicked button.
        button.addEventListener('click', () => {
            const passwordInputId = button.getAttribute('aria-controls');
            const passwordInput = passwordInputId ? document.getElementById(passwordInputId) : null;
            if (!(passwordInput instanceof HTMLInputElement)) {
                return;
            }

            const isVisible = passwordInput.type === 'password';
            passwordInput.type = isVisible ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(isVisible));
            button.setAttribute(
                'aria-label',
                `${isVisible ? 'Hide' : 'Show'} ${button.dataset.passwordLabel}`
            );
        });
    });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
