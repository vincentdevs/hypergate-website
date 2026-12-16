<?php
/* Local only: every email WordPress sends goes to the Mailpit catcher (http://localhost:8026). */
add_action( 'phpmailer_init', function ( $m ) { $m->isSMTP(); $m->Host = 'mail'; $m->Port = 1025; $m->SMTPAuth = false; $m->SMTPAutoTLS = false; } );
/* Local only: WordPress' default sender wordpress@localhost is not a valid address, so PHPMailer refuses it. */
add_filter( 'wp_mail_from', fn( $from ) => str_ends_with( $from, '@localhost' ) ? 'wordpress@hypergate.test' : $from, 99 );
