<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Unauthorized Access',
        'message' => 'Well, this is embarrassing, you are not authorized to access or perform this function. '.
            'Click <a href=":link">here</a> to go back to the home page.',
    ],
    404 => [
        'title'   => 'Page Not Found',
        'message' => 'Well, this is embarrassing, the page you requested does not exist.'.
            'Click <a href=":link">here</a> to go back to the home page.',
        'not_exist' => 'The page you requested does not exist.',
    ],
    500 => [
        'title'   => 'Server Error',
        'message' => 'Something went wrong on our side. If you are a pilot, tell your webmaster what you did to get here.',
    ],
    503 => [
        'title'   => 'Internal Error',
        'message' => 'An Error Occured',
    ],
    'addon_process' => [
        'timeout' => 'The update did not finish within :seconds seconds.',
        'killed'  => 'The server stopped the PHP process (signal :signal). The server may be out of memory.',
        'stopped' => 'The PHP process ended with code :code.',
    ],
    'database_unreachable' => [
        'title'   => 'Temporarily unavailable',
        'message' => 'This site is down right now. Please try again shortly.',
    ],
    'not_installed' => [
        'title'   => 'Not set up yet',
        'message' => 'phpvms is not set up yet. If you run this site, open the installer to finish setup.',
        'link'    => 'Open the installer',
    ],
    'not_authorized'         => 'Well, this is embarrassing, you are not authorized to access or perform this function.',
    'go_home'                => 'Go Home',
    'go_back'                => 'Go Back',
    'page_missing'           => 'Well, this is embarrassing, the page you requested does not exist.',
    'inform_webmaster'       => 'If you are a regular user, please inform your webmaster of this error with the steps to how you got it.',
    'for_administrators'     => 'For Administrators:',
    'check_logs'             => 'Check Laravel logs for error details',
    'enable_debug'           => 'Enable :setting in the environment file and revisit this page',
    'disable_debug'          => "Once you enabled :setting, for security reasons, remember to disable it after you're done.",
    'once_more_information'  => 'Once you have more information:',
    'ask_for_help'           => 'Ask for help with all necessary details',
    'resolve_yourself'       => 'Attempt to resolve the issue yourself if possible',
    'screenshot_notice'      => "Sharing a screenshot of this page won't help. Include detailed information instead.",
    'docs_link'              => 'phpVMS Docs | Getting Help',
    'maintenance_page_title' => 'Server Maintenance',
    'maintenance_title'      => "We'll Be Right Back!",
    'maintenance_message'    => "Our server is currently undergoing maintenance, we'll be back online shortly. Thank you for your patience!",
    'page_forbidden'         => 'You do not have permission to access this page.',
    'action_unavailable'     => 'This action is not available right now.',
];
