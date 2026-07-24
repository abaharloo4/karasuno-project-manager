<?php
ob_start(); // Start output buffering
?>

    <!--Start you code here -->
    <div class="kpm_email_content_left">
        <img src="<?php echo esc_url($userData['photo']);?>" alt="<?php echo esc_attr($userData['display_name']); ?>" class="kpm-avatar">
    </div>
    <div class="kpm_email_content_right">
        <p class="kpm_user_name"><?php echo esc_html($userData['display_name']); ?></p>
        <p class="kpm_email_details"><?php echo wp_kses_post($body); ?></p>
        <div class="kpm_invitation_button">
            <a style="background: none; text-decoration: none; color: #FFF" target="_blank" href="<?php echo esc_url($boardLink); ?>"><?php echo esc_html($btn_title); ?></a>
        </div>
        <p class="kpm_email_details kpm_invite_error">
            <?php 
            printf(
                esc_html__('If you're having trouble clicking the "%s" button, copy and paste the URL below into your web browser:', 'karasuno-project-manager'),
                esc_html($btn_title)
            ); 
            ?>
        </p>
        <p class="kpm_email_details"><?php echo esc_url($boardLink); ?></p>
    </div>


    <!--end your code here -->
<?php
$content = ob_get_clean(); // Get the content and clean the buffer
// Include the template and pass the content
include 'template.php';