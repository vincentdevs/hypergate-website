<?php
/* Local only: recreates hypergate.com's Ninja Forms form 3 ("Contact Form") with the same field keys, types,
   labels and required flags as the live form (read from https://hypergate.com/get-in-touch/ on 2026-12-14),
   plus the usual Store Submission, Email and Success Message actions. Run: wp eval-file setup/form-3.php */
$opt = function ( $pairs ) { $o = array(); $i = 0; foreach ( $pairs as $l => $v ) { $o[] = array( 'label' => $l, 'value' => $v, 'calc' => '', 'selected' => 0, 'order' => $i++ ); } return $o; };
$f = function ( $key, $type, $label, $req, $order, $extra = array() ) { return ( $extra + array( 'key' => $key, 'type' => $type, 'label' => $label, 'required' => $req, 'order' => $order, 'label_pos' => 'above' ) ); };
$import = array(
	'settings' => array( 'title' => 'Contact Form', 'default_label_pos' => 'above', 'show_title' => 1, 'clear_complete' => 1, 'hide_complete' => 1, 'key' => '', 'add_submit' => 1, 'currency' => '' ),
	'fields'   => array(
		$f( 'product_1577779970342', 'listselect', 'Product', 1, 1, array( 'options' => $opt( array( 'Hypergate Authenticator' => 'Hypergate Authenticator', 'Hypergate Files ' => 'Hypergate Files ', 'Both' => 'Both' ) ) ) ),
		$f( 'company_1553245211770', 'textbox', 'Company', 1, 2 ),
		$f( 'first_name_1553245273499', 'textbox', 'First Name', 1, 3 ),
		$f( 'last_name_1553245283196', 'textbox', 'Last Name', 1, 4 ),
		$f( 'phone_number_1553261414870', 'phone', 'Phone Number', 1, 5 ),
		$f( 'email_1553245294249', 'email', 'Email', 1, 6 ),
		$f( 'how_can_we_help_you_1643625092168', 'textarea', 'How can we help you', 0, 7 ),
		$f( 'how_did_you_find_us_1713188100031', 'listselect', 'How did you find us? ', 0, 8, array( 'options' => $opt( array( '-' => '-', 'Google Search' => 'google-search', 'LinkedIn ' => 'linkedin', 'Through a Partner ' => 'through-a-partner', 'Recommendation from a Friend/Colleague' => 'recommendation', 'Through a Forum/Blog' => 'forum-blog', 'Through an Event ' => 'through-an-event', 'Other' => 'other' ) ) ) ),
		$f( 'submit_1553245120115', 'submit', 'Submit', 0, 9, array( 'processing_label' => 'Processing' ) ),
	),
	'actions'  => array(
		array( 'type' => 'save', 'label' => 'Store Submission', 'active' => 1 ),
		array( 'type' => 'email', 'label' => 'Sales notification', 'active' => 1, 'to' => 'sales@hypergate.test', 'email_subject' => 'Hypergate demo request', 'email_message' => '{fields_table}', 'email_format' => 'html', 'from_name' => 'Hypergate website', 'reply_to' => '{field:email_1553245294249}' ),
		array( 'type' => 'successmessage', 'label' => 'Success Message', 'active' => 1, 'success_msg' => 'Thank you.' ),
	),
);
$existing = Ninja_Forms()->form( 3 )->get();
if ( $existing && $existing->get_setting( 'title' ) ) { echo "form 3 exists\n"; return; }
$id = Ninja_Forms()->form()->import_form( $import, true, 3 );
echo "imported form ", var_export( $id, true ), "\n";
