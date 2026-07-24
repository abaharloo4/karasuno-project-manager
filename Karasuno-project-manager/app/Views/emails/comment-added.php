<?php if(!defined( 'ABSPATH' ))  exit; // if accessed directly exit ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <?php include(karasuno_project_manager_PLUGIN_PATH.'app/Views/emails/common-style.php'); ?>

</head>
<body>
<div class="kpm_email_notification">
    <div class="kpm_email_notification_top">
        <?php include(karasuno_project_manager_PLUGIN_PATH.'app/Views/emails/common-header.php'); ?>
        <div class="kpm_email_notification_contents">
            <div class="kpm_email_content">
                <div class="kpm_email_content_left">
                    <img src="<?php echo esc_url($userData['photo']);?>" alt="<?php echo esc_attr($userData['display_name']); ?>" class="kpm-avatar">
                </div>
                <div class="kpm_email_content_right">
                    <p class="kpm_user_name"><?php echo esc_html($userData['display_name']); ?></p>
                    <p class="kpm_email_details"><?php echo wp_kses_post($body); ?></p>
                    <div class="kpm_email_comment"><?php echo wp_kses_post($comment); ?></div>
                </div>
            </div>
        </div>
        <div class="kpm_email_notification_bottom">
            <?php if(!defined('KARASUNO_PROJECT_MANAGER_PRO')): ?>
                <span class="kpm_email_footer_text"><?php esc_html_e('Powered By', 'karasuno-project-manager'); ?>
                <strong style="color: #6268F1"><a href="https://KarasunoProjectManager.com?utm_source=wp&utm_medium=wp_mail&utm_campaign=footer">مدیریت پروژه کاراسونو</a> </strong>
            </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="kpm_email_notification_footer">
        <?php $footer_text = ''; ?>
        <?php echo wp_kses_post(apply_filters('karasuno_project_manager/email_footer', $footer_text)); ?>
    </div>
</div>
</body>
</html>