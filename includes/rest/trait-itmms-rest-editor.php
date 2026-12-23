<?php
/**
 * ITMMS_REST_Editor methods for ITMMS_REST.
 *
 * @package MasjidOS
 */

defined( 'ABSPATH' ) || exit;

/**
 * Site data records used by the block editor.
 */
trait ITMMS_REST_Editor {

	public function can_edit_editor_data( WP_REST_Request $request ): bool {
		return ITMMS_Editor_Data::can_edit( (string) $request['id'] );
	}

	public function get_editor_data( WP_REST_Request $request ): WP_REST_Response {
		return rest_ensure_response( ITMMS_Editor_Data::get( (string) $request['id'] ) );
	}

	/**
	 * @return WP_REST_Response|WP_Error
	 */
	public function update_editor_data( WP_REST_Request $request ) {
		return rest_ensure_response( ITMMS_Editor_Data::save( (string) $request['id'], $request->get_json_params() ?: [] ) );
	}
}
