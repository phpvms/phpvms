<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Dep.Airport',
            'arr_airport'  => 'Arr.Airport',
            'equipment'    => 'Equipment',
            'flight_time'  => 'Flight Time',
            'distance'     => 'Distance',
            'landing_rate' => 'Landing Rate',
            'legs'         => 'Legs',
        ],

        'pirep_filed'        => 'Flight :ident Filed',
        'pirep_filed_status' => 'Flight :ident :verb',
        'pirep_diverted'     => 'Flight :ident Diverted',

        'diverted' => [
            'pilot_in_command'   => 'Pilot In Command: :pilot',
            'flight_no'          => 'Flight #',
            'orig'               => 'Orig',
            'dest'               => 'Dest',
            'equipment'          => 'Equipment',
            'diverted'           => 'Diverted',
            'reason'             => 'Reason',
            'not_reported'       => 'Not Reported',
            'reason_crashed'     => 'Crashed Near :airport',
            'reason_operational' => 'Operational',
        ],
        'flight_by'             => 'Flight by :mention',
        'award_received'        => 'Received award :award',
        'awarded_to'            => 'Awarded to :mention',
        'rank_changed'          => 'Rank changed :rank',
        'rank_changed_for'      => 'Rank changed for :mention',
        'news'                  => 'News: :subject',
        'read_more'             => 'Read more',
        'user_registered'       => 'New User Registered: :ident',
        'tour_completed'        => 'Completed the tour :tour',
        'tour_completed_by'     => 'Flown by :mention',
        'monthly_finances'      => 'Finances for :month',
        'monthly_finances_line' => '**:airline** (:currency): income :credits, expenses :debits, net **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'is initialized',
            'SCH' => 'is scheduled',
            'BST' => 'is boarding',
            'RDT' => 'is ready for start',
            'PBT' => 'is pushing back',
            'OFB' => 'has departed',
            'DIR' => 'is ready for de-icing',
            'DIC' => 'is de-icing',
            'GRT' => 'on ground return',
            'TXI' => 'is taxiing',
            'TOF' => 'has taken off',
            'ICL' => 'in initial climb',
            'TKO' => 'is enroute',
            'ENR' => 'is enroute',
            'DV'  => 'has diverted',
            'TEN' => 'on approach',
            'APR' => 'on approach',
            'FIN' => 'on final approach',
            'LDG' => 'is landing',
            'LAN' => 'has landed',
            'ONB' => 'has arrived',
            'ARR' => 'has arrived',
            'DX'  => 'is cancelled',
            'PSD' => 'is paused',
            'EMG' => 'in emergency descent',
        ],
    ],
    'mail' => [
        'thanks'         => 'Thanks,',
        'pirep_accepted' => [
            'title'   => 'PIREP Accepted!',
            'body'    => 'Your PIREP has been accepted',
            'subject' => 'PIREP Accepted!',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP Rejected!',
            'body'    => 'Your PIREP has been rejected',
            'subject' => 'PIREP Rejected!',
        ],
        'invite' => [
            'title'   => 'You have been invited to join :app!',
            'body'    => 'You can use the link below to register an account with this email address.',
            'button'  => 'Register now',
            'subject' => 'You have been invited to join :app',
        ],
        'management'        => 'Management, :app',
        'new_login_details' => [
            'intro'          => 'Your new login details for :app follow:',
            'do_not_share'   => 'Do not share this information with anyone else!',
            'email'          => 'E-Mail Address:',
            'password'       => 'Temporary Password:',
            'ready'          => 'Your account is now ready for use.',
            'reset_password' => 'Upon first login, please reset your password.',
            'button'         => 'Login & Reset Password',
        ],
        'thanks_for_signing_up' => 'Thanks for signing up, :name!',
        'user_pending'          => [
            'body'    => 'You will be notified as soon as your account is approved!',
            'subject' => 'Your registration is pending',
        ],
        'user_registered' => [
            'body'    => 'Your account is ready to use.',
            'button'  => 'Visit your account now!',
            'subject' => 'Welcome to :app!',
        ],
        'user_rejected' => [
            'title'   => 'Hi :name,',
            'body'    => 'Your registration to our airline was denied. Please contact an administrator with any questions you may have.',
            'subject' => 'Your registration has been denied',
        ],
        'pilot_id_range' => [
            'title'    => 'Pilot ID Range Utilization',
            'capacity' => 'The configured pilot ID range (:start-:end) is at :percent% capacity.',
            'in_use'   => ':taken of :total pilot IDs are in use.',
            'subject'  => 'Pilot ID range utilization at :percent%',
        ],
        'pirep_submitted' => [
            'title'   => 'New PIREP Submitted',
            'body'    => 'A new PIREP has been submitted by :pilot',
            'subject' => 'New PIREP Submitted',
        ],
        'admin_user_registered' => [
            'title'   => 'A new user has signed up!',
            'name'    => 'Name: :name!',
            'email'   => 'Email: :email',
            'state'   => 'State: :state',
            'subject' => 'A new user registered',
        ],
        'admin_user_leave' => [
            'title'            => 'A pilot is on leave',
            'pilot'            => 'Pilot: :pilot',
            'last_pirep'       => 'Last PIREP: :date',
            'no_pirep'         => 'No PIREP yet',
            'last_login'       => 'Last login: :date',
            'never_signed_in'  => 'Never signed in',
            'view_pilot'       => 'View pilot',
            'subject'          => 'A pilot is marked as on leave',
            'returned_title'   => 'A pilot is back from leave',
            'returned_subject' => 'A pilot is back from leave',
        ],
    ],
    'email_failure' => [
        'title'          => 'Email delivery failed',
        'body'           => 'Email delivery failed: :error',
        'body_recipient' => 'Email to :recipient failed: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Journal currencies updated',
        'updated_body' => 'Journals and transactions are now in :currency.',
        'failed'       => 'Journal currency update failed',
    ],
    'addons' => [
        'v7_skipped'      => 'phpvms 7 modules were skipped',
        'v7_skipped_body' => 'These modules need an 8.x version and are not loaded: :modules. Their files and data are kept.',
        'disabled'        => 'Addon ":name" was disabled',
        'disabled_body'   => ':source failed: :error Fix the addon, then enable it again.',
    ],
    'pilot_id_range' => [
        'title' => 'Pilot ID range utilization at :percent%',
        'body'  => ':taken of :total pilot IDs are in use (range :start-:end).',
    ],
];
