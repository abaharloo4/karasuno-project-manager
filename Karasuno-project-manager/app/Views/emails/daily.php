<?php
ob_start(); // Start output buffering
?>


    <!--Start you code here -->
    <div class="kpm_daily_reminder">
        <div class="kpm_email_greeting">
            <strong class="kpm_bg_white">
                <?php 
                printf(
                    esc_html__('Good Morning, %s!', 'karasuno-project-manager'),
                    esc_html($name)
                ); 
                ?>
            </strong>
            <p class="kpm_bg_white">
                <?php 
                printf(
                    esc_html__("It's %s. Here's your task summary for today:", 'karasuno-project-manager'),
                    esc_html(date_i18n('l, F j, Y'))
                ); 
                ?>
            </p>
        </div>

        <strong class="kpm_bg_white" style="font-size: 15px"><?php echo __('Tasks Due Today:', 'karasuno-project-manager'); ?></strong>

        <ul class="kpm_email_task_list_group">
            <?php foreach ($tasks as $task): ?>
                <li class="kpm_email_task_list_item">
                    <a target="_blank"
                       href="<?php echo esc_url($page_url . 'boards/' . absint($task->board->id) . '/tasks/' . absint($task->id) . '-' . sanitize_title(substr($task->title, 0, 10))); ?>">
                        <?php echo esc_html($task->title); ?>
                    </a>
                    <?php esc_html_e('task of board', 'karasuno-project-manager'); ?>
                    <a target="_blank"
                       href="<?php echo esc_url($page_url . 'boards/' . absint($task->board->id)); ?>">
                        <?php echo esc_html($task->board->title); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>


    <!--end your code here -->


<?php
$content = ob_get_clean(); // Get the content and clean the buffer
// Include the template and pass the content
include 'template.php';