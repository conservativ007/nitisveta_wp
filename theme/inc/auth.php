<?php

/**
 * Registration, authentication and welcome email customization.
 *
 * @package Нити_Света
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Customize the Russian welcome email with a one-time account login link.
 *
 * @param string $message Email HTML.
 * @param string $slug Email template slug.
 * @return string
 */
function nitisveta_customize_welcome_email($message, $slug)
{
    if ('welcome_email' !== $slug) {
        return $message;
    }

    $user_id = absint(um_user('ID'));
    $login_url = 'https://nitisveta.ru/login/';

    if ($user_id) {
        $token = wp_generate_password(64, false, false);
        $token_hash = hash('sha256', $token);
        $expires = time() + WEEK_IN_SECONDS;

        $saved_hash = update_user_meta($user_id, '_nitisveta_magic_login_hash', $token_hash);
        $saved_expires = update_user_meta($user_id, '_nitisveta_magic_login_expires', $expires);

        if (false !== $saved_hash && false !== $saved_expires) {
            $login_url = add_query_arg(
                [
                    'nitisveta_login' => '1',
                    'user' => $user_id,
                    'token' => $token,
                ],
                'https://nitisveta.ru/'
            );
        }
    }

    ob_start();
    ?>
    <div style="max-width:560px;margin:40px auto;padding:20px;background:#ffffff;border-radius:5px;font-family:Arial,Helvetica,sans-serif;font-size:16px;line-height:1.6;color:#444444;">
        <div style="padding:10px 0;border-bottom:3px solid #eeeeee;text-align:center;font-size:26px;font-weight:600;">
            Нити Света
        </div>
        <div style="padding:30px;">
            <h1 style="margin:0 0 20px;font-size:26px;line-height:1.3;text-align:center;color:#3b2f4a;">
                Добро пожаловать!
            </h1>
            <p style="margin:0 0 16px;">Спасибо за регистрацию. Ваш личный кабинет уже создан.</p>
            <p style="margin:0 0 24px;">В нём сохраняются ваши промокоды, избранное и история заказов.</p>
            <p style="margin:0 0 24px;text-align:center;">
                <a href="<?php echo esc_url($login_url); ?>" style="display:inline-block;padding:13px 30px;border-radius:4px;background:#ef3343;color:#ffffff;text-decoration:none;font-weight:600;">
                    Перейти в личный кабинет
                </a>
            </p>
            <p style="margin:0;color:#777777;font-size:14px;">
                Ссылка действует 7 дней и открывается один раз. Если срок истёк, войдите на сайте с вашим e-mail и паролем.
            </p>
        </div>
        <div style="padding:20px 30px;border-top:3px solid #eeeeee;color:#777777;font-size:14px;">
            Если вы не регистрировались на сайте, просто проигнорируйте это письмо.<br>
            С уважением, команда
            <a href="https://nitisveta.ru/" style="color:#3ba1da;text-decoration:none;">«Нити Света»</a>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

add_filter('um_email_send_message_content', 'nitisveta_customize_welcome_email', 10, 2);

/**
 * Set the welcome email subject in Russian.
 *
 * @param string $subject Email subject.
 * @param string $template Email template slug.
 * @return string
 */
function nitisveta_welcome_email_subject($subject, $template)
{
    if ('welcome_email' === $template) {
        return 'Добро пожаловать в «Нити Света»!';
    }

    return $subject;
}

add_filter('um_email_send_subject', 'nitisveta_welcome_email_subject', 10, 2);

/**
 * Make the email field required in the registration form.
 *
 * @param array $fields Form fields.
 * @param int $form_id Form ID.
 * @return array
 */
function nitisveta_require_registration_email_field($fields, $form_id)
{
    if (66 === absint($form_id) && is_array($fields) && isset($fields['user_email'])) {
        $fields['user_email']['required'] = 1;
    }

    return $fields;
}

add_filter('um_get_form_fields', 'nitisveta_require_registration_email_field', 100, 2);

/**
 * Reject registration before Ultimate Member can create a fallback email.
 *
 * @param array $submitted_data Submitted form values.
 * @param array $form_data Form settings.
 */
function nitisveta_require_registration_email($submitted_data, $form_data)
{
    if ('register' !== ($form_data['mode'] ?? '')) {
        return;
    }

    $email = isset($submitted_data['user_email'])
        ? sanitize_email(wp_unslash($submitted_data['user_email']))
        : '';

    if (!$email || !is_email($email)) {
        UM()->form()->add_error('user_email', 'Укажите корректный e-mail.');
    }
}

add_action('um_submit_form_errors_hook__registration', 'nitisveta_require_registration_email', 1, 2);

/**
 * Check whether an email can be used for registration before form submission.
 */
function nitisveta_check_registration_email()
{
    check_ajax_referer('nitisveta_registration_email', 'nonce');

    $email = isset($_POST['email']) ? sanitize_email(wp_unslash($_POST['email'])) : '';

    if (!$email || !is_email($email)) {
        wp_send_json_error(['message' => 'Укажите корректный e-mail.'], 400);
    }

    wp_send_json_success(['available' => !email_exists($email)]);
}

add_action('wp_ajax_nitisveta_check_registration_email', 'nitisveta_check_registration_email');
add_action('wp_ajax_nopriv_nitisveta_check_registration_email', 'nitisveta_check_registration_email');

/**
 * Authenticate the login form without reloading the page.
 */
function nitisveta_ajax_login()
{
    check_ajax_referer('nitisveta_login', 'nonce');

    $login = isset($_POST['login']) ? sanitize_text_field(wp_unslash($_POST['login'])) : '';
    $password = isset($_POST['password']) ? (string) wp_unslash($_POST['password']) : '';

    if (!$login || !$password) {
        wp_send_json_error(['message' => 'Введите e-mail и пароль.'], 400);
    }

    if (is_email($login)) {
        $user = get_user_by('email', $login);
        if ($user) {
            $login = $user->user_login;
        }
    }

    $user = wp_signon(
        [
            'user_login' => $login,
            'user_password' => $password,
            'remember' => !empty($_POST['rememberme']),
        ],
        is_ssl()
    );

    if (is_wp_error($user)) {
        wp_send_json_error(['message' => 'Неверный e-mail или пароль.'], 401);
    }

    $status = get_user_meta($user->ID, 'account_status', true);
    if (!empty($status) && 'approved' !== $status) {
        wp_clear_auth_cookie();
        wp_send_json_error(['message' => 'Этот аккаунт пока недоступен для входа.'], 403);
    }

    wp_send_json_success([
        'redirect' => user_can($user->ID, 'manage_options')
            ? admin_url()
            : home_url('/profile/'),
    ]);
}

add_action('wp_ajax_nitisveta_ajax_login', 'nitisveta_ajax_login');
add_action('wp_ajax_nopriv_nitisveta_ajax_login', 'nitisveta_ajax_login');

/**
 * Explain that a registration email is already in use.
 *
 * @param array $submitted_data Submitted form values.
 * @param array $form_data Form settings.
 */
function nitisveta_registration_email_exists_error($submitted_data, $form_data)
{
    if ('register' !== ($form_data['mode'] ?? '')) {
        return;
    }

    $email = isset($submitted_data['user_email']) ? sanitize_email(wp_unslash($submitted_data['user_email'])) : '';

    if ($email && email_exists($email)) {
        UM()->form()->add_error(
            'user_email',
            'Этот e-mail уже зарегистрирован. Войдите в аккаунт или восстановите пароль.'
        );
    }
}

add_action('um_submit_form_errors_hook_', 'nitisveta_registration_email_exists_error', 9, 2);

/**
 * Log a user in from the one-time link in the welcome email.
 */
function nitisveta_handle_magic_login()
{
    if (empty($_GET['nitisveta_login'])) {
        return;
    }

    $user_id = isset($_GET['user']) ? absint(wp_unslash($_GET['user'])) : 0;
    $token = isset($_GET['token']) ? sanitize_text_field(wp_unslash($_GET['token'])) : '';
    $stored_hash = $user_id ? get_user_meta($user_id, '_nitisveta_magic_login_hash', true) : '';
    $expires = $user_id ? absint(get_user_meta($user_id, '_nitisveta_magic_login_expires', true)) : 0;

    if (
        !$user_id
        || !$token
        || !$stored_hash
        || empty($expires)
        || $expires < time()
        || !hash_equals($stored_hash, hash('sha256', $token))
    ) {
        wp_safe_redirect(home_url('/login/'));
        exit;
    }

    $user = get_user_by('ID', $user_id);
    if (!$user) {
        wp_safe_redirect(home_url('/login/'));
        exit;
    }

    delete_user_meta($user_id, '_nitisveta_magic_login_hash');
    delete_user_meta($user_id, '_nitisveta_magic_login_expires');
    nocache_headers();
    wp_set_current_user($user_id);
    wp_set_auth_cookie($user_id, true, is_ssl());
    do_action('wp_login', $user->user_login, $user);

    wp_safe_redirect(home_url('/profile/'));
    exit;
}

add_action('init', 'nitisveta_handle_magic_login');

/**
 * Redirect newly approved users to the custom account page.
 *
 * Ultimate Member sends the welcome email and logs the user in before this hook runs.
 *
 * @param int $user_id Newly registered user ID.
 */
function nitisveta_redirect_after_registration($user_id)
{
    if (!get_userdata($user_id)) {
        return;
    }

    wp_safe_redirect(home_url('/profile/'));
    exit;
}

add_action('um_registration_after_auto_login', 'nitisveta_redirect_after_registration');

/**
 * Send regular users to their cabinet after a successful login.
 *
 * @param string $url Default redirect URL.
 * @param int $user_id Logged-in user ID.
 * @return string
 */
function nitisveta_redirect_after_login($url, $user_id)
{
    if (user_can($user_id, 'manage_options')) {
        return $url;
    }

    return home_url('/profile/');
}

add_filter('um_login_redirect_url', 'nitisveta_redirect_after_login', 10, 2);
