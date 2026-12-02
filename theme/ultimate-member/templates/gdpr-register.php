<?php
/**
 * Template for the GDPR checkbox in the registration form.
 *
 * @package Нити_Света
 */

if (!defined('ABSPATH')) {
    exit;
}

$policy_id = !empty($args['use_gdpr_content_id']) ? absint($args['use_gdpr_content_id']) : 0;
$policy_url = $policy_id ? get_permalink($policy_id) : get_privacy_policy_url();
$confirm = !empty($args['use_gdpr_agreement'])
    ? $args['use_gdpr_agreement']
    : __('Please confirm that you agree to our privacy policy', 'ultimate-member');
$errors = UM()->form()->errors;
?>

<div class="um-field um-field-type_terms_conditions" data-key="use_terms_conditions_agreement" style="display:block;padding:0;">
    <div class="um-field-area">
        <?php if ($policy_url) : ?>
            <a class="um-gdpr-policy-link" href="<?php echo esc_url($policy_url); ?>">
                Политика обработки персональных данных
            </a>
        <?php endif; ?>
    </div>
    <div class="um-field-area">
        <label class="um-field-checkbox">
            <input type="checkbox" name="use_gdpr_agreement" value="1">
            <span class="um-field-checkbox-state">
                <i class="um-icon-android-checkbox-outline-blank"></i>
            </span>
            <span class="um-field-checkbox-option"><?php echo esc_html($confirm); ?></span>
        </label>

        <?php if (isset($errors['use_gdpr_agreement'])) : ?>
            <?php
            $error_message = !empty($args['use_gdpr_error_text'])
                ? $args['use_gdpr_error_text']
                : __('Please confirm your acceptance of our privacy policy', 'ultimate-member');
            ?>
            <p class="um-notice err">
                <i class="um-icon-ios-close-empty" onclick="jQuery(this).parent().fadeOut();"></i>
                <?php echo esc_html($error_message); ?>
            </p>
        <?php endif; ?>

        <div class="um-clear"></div>
    </div>
</div>
