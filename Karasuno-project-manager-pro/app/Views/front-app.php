<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <title>Projects - <?php echo esc_attr(get_bloginfo('name')); ?></title>
    <meta charset='utf-8'>

    <meta name="viewport"
          content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=0,viewport-fit=cover"/>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="description" content="<?php echo esc_attr(get_bloginfo('description')); ?>">
    <meta name="robots" content="noindex">

    <link rel="icon" type="image/x-icon" href="<?php echo get_site_icon_url(); ?>"/>

    <?php wp_head(); ?>

    <style>
        html, body {
            margin-top: 0 !important;
        }

        .fbs_full_screen_btn {
            display: none !important;
        }

        body {
            background: #f0f0f1;
            color: #3c434a;
            font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;
            font-size: 13px;
            line-height: 1.4em;
        }

        body * {
            box-sizing: border-box;
            font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Oxygen-Sans,Ubuntu,Cantarell,"Helvetica Neue",sans-serif;
        }

        .fbs_front {
            display: block;
            width: 100%;
        }

        .fbs_front .fbs_regular_view {
            max-width: 1120px;
            margin: 0 auto !important;
        }

        .fframe_main-menu-items {
            margin-left: 0;
        }

        footer#footer {
            display: block;
            text-align: center;
            margin: 0;
        }

        .fbs_front .fframe_body {
            margin-left: 0 !important;
        }

        ul.fbs_board_setting_list_container {
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .fbs_front .karasuno_project_manager_databox {
            height: calc(100vh - 60px);
        }

        body.karasuno-project-manager-page #wpbody #fbs_tasks_wrapper, .toplevel_page_karasuno-project-manager #wpbody #fbs_tasks_wrapper {
            height: calc(100vh - 145px);
        }

        .fbs_right_sidebar .fbs_notification_header, .fbs_right_sidebar .fbs_right_sidebar_header, .fbs_filters_sidebar .fbs_filters_hearder, .kpm-add_new_board .head {
            padding: 0 0 24px !important;
            margin: 0 !important;
        }
    </style>

    <?php if (!get_current_user_id()): ?>
        <style>
            .fbs_login_form {
                margin: 100px auto;
                max-width: 500px;
                background: white;
                border-radius: 5px;
            }
            .fbs_login_form {
                .fbs_login_form_heading {
                    padding: 20px;
                    background: #fbfbfb;
                    border-bottom: 1px solid #e5e7eb;
                    font-size: 20px;
                    font-weight: 500;
                    border-top-left-radius: 5px;
                    border-top-right-radius: 5px;
                    text-align: center;
                }
            }

            .fbs_login_wrap {
                padding: 20px;
                border-bottom-left-radius: 5px;
                border-bottom-right-radius: 5px;
            }
            #loginform p {
                margin-bottom: 10px;
                display: block;
            }
            #loginform * {
                box-sizing: border-box;
            }
            #loginform p > label {
                font-size: 14px;
                font-weight: 500;
                display: block;
            }
            input.input {
                width: 100%;
                padding: 10px;
                border: 1px solid #e5e7eb;
                border-radius: 5px;
                margin-top: 5px;
            }
            .button-primary {
                background: #3b82f6;
                color: white;
                border: none;
                padding: 10px 20px;
                border-radius: 5px;
                cursor: pointer;
                margin-top: 10px;
            }
        </style>

        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function () {
                // get the current full url
                var currentUrl = window.location.href;

                // set to input[name=redirect_to] value as current url
                document.querySelector('input[name=redirect_to]').value = currentUrl;
            });
        </script>
    <?php endif; ?>

    <?php do_action('karasuno_project_manager/front_head'); ?>
    
    <?php
    // Ensure karasunoProjectManagerVars is defined before any scripts use it
    $app = \KarasunoProjectManager\App\App::getInstance();
    $adminMenuHandler = new \KarasunoProjectManager\App\Hooks\Handlers\AdminMenuHandler();
    $addonVars = $adminMenuHandler->getAddonVars($app);
    $localizedScript = 'var karasunoProjectManagerVars = ' . wp_json_encode($addonVars) . ';';
    ?>
    <script type="text/javascript">
        <?php echo $localizedScript; ?>
        // Add alias for backward compatibility
        if (typeof fluentAddonVars === "undefined" && typeof karasunoProjectManagerVars !== "undefined") {
            var fluentAddonVars = karasunoProjectManagerVars;
        }
    </script>

    <?php if (!empty($route_path)): ?>
    <script type="text/javascript">
        // Convert URL path to hash route for JavaScript router
        (function() {
            var routePath = <?php echo wp_json_encode($route_path); ?>;
            
            if (routePath) {
                // Ensure route path starts with /
                if (!routePath.startsWith('/')) {
                    routePath = '/' + routePath;
                }
                
                var targetHash = '#' + routePath;
                
                // Use replaceState to update hash without triggering navigation
                // This ensures the Vue router picks up the correct route on initialization
                if (window.history && window.history.replaceState) {
                    // Update URL hash without page reload
                    if (window.location.hash !== targetHash) {
                        window.history.replaceState(null, null, targetHash);
                    }
                } else {
                    // Fallback for older browsers
                    if (!window.location.hash || window.location.hash !== targetHash) {
                        window.location.hash = targetHash;
                    }
                }
            }
        })();
    </script>
    <?php endif; ?>
    
    <script type="text/javascript">
        // Enhanced error logging for debugging
        (function() {
            // Verify karasunoProjectManagerVars is defined (silent check)
            if (typeof karasunoProjectManagerVars === 'undefined') {
                console.error('karasunoProjectManagerVars is not defined!');
            }
            
            // Enhanced error handler
            window.addEventListener('error', function(e) {
                if (e.message && e.message.includes('Cannot read properties of undefined')) {
                    console.error('Undefined property error detected:', {
                        message: e.message,
                        filename: e.filename,
                        lineno: e.lineno,
                        colno: e.colno,
                        stack: e.error?.stack
                    });
                }
            });
        })();
    </script>

</head>
<body class="karasuno-project-manager-page">

<div id="wpbody" class="karasuno_project_manager_front">
    <?php echo $content; ?>
</div>

<?php wp_footer(); ?>

<?php do_action('karasuno_project_manager/front_footer'); ?>

</body>
</html>
