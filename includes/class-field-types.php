<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Field_Types {
	public static function supported(): array {
		return array(
			'text'       => __( 'Text', 'itemnotes-pro' ),
			'textarea'   => __( 'Textarea', 'itemnotes-pro' ),
			'dropdown'   => __( 'Dropdown', 'itemnotes-pro' ),
			'checkbox'   => __( 'Checkbox', 'itemnotes-pro' ),
			'radio'      => __( 'Radio', 'itemnotes-pro' ),
			'number'     => __( 'Number', 'itemnotes-pro' ),
			'date'       => __( 'Date', 'itemnotes-pro' ),
			'time'       => __( 'Time', 'itemnotes-pro' ),
			'file'       => __( 'File Upload', 'itemnotes-pro' ),
			'hidden'     => __( 'Hidden', 'itemnotes-pro' ),
			'quantity'   => __( 'Quantity Based', 'itemnotes-pro' ),
		);
	}

	public static function render( array $field, $value = '' ): string {
		$id          = esc_attr( $field['id'] ?? '' );
		$type        = sanitize_key( $field['type'] ?? 'text' );
		$label       = esc_html( $field['label'] ?? '' );
		$required    = ! empty( $field['required'] );
		$placeholder = esc_attr( $field['placeholder'] ?? '' );
		$max_chars   = (int) ( $field['max_chars'] ?? 0 );
		$options     = self::parse_options( (string) ( $field['options'] ?? '' ) );

		$required_attr = $required ? 'required' : '';
		$required_mark = $required ? ' <span class="inp-required">*</span>' : '';
		$name          = 'inp_fields[' . $id . ']';
		$html          = '<div class="inp-field inp-type-' . esc_attr( $type ) . '" data-field-id="' . $id . '">';

		if ( 'hidden' !== $type ) {
			$html .= '<label for="' . $id . '">' . $label . $required_mark . '</label>';
		}

		switch ( $type ) {
			case 'textarea':
				$html .= '<textarea id="' . $id . '" name="' . esc_attr( $name ) . '" placeholder="' . $placeholder . '" ' . $required_attr . '>' . esc_textarea( (string) $value ) . '</textarea>';
				break;
			case 'dropdown':
				$html .= '<select id="' . $id . '" name="' . esc_attr( $name ) . '" ' . $required_attr . '>';
				$html .= '<option value="">' . esc_html__( 'Select an option', 'itemnotes-pro' ) . '</option>';
				foreach ( $options as $opt ) {
					$html .= '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
				}
				$html .= '</select>';
				break;
			case 'checkbox':
				$html .= '<input type="checkbox" id="' . $id . '" name="' . esc_attr( $name ) . '" value="1" />';
				break;
			case 'radio':
				foreach ( $options as $index => $opt ) {
					$rid   = $id . '_' . $index;
					$html .= '<label class="inp-inline" for="' . esc_attr( $rid ) . '"><input type="radio" id="' . esc_attr( $rid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $opt ) . '" /> ' . esc_html( $opt ) . '</label>';
				}
				break;
			case 'number':
			case 'date':
			case 'time':
				$html .= '<input type="' . esc_attr( $type ) . '" id="' . $id . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . $placeholder . '" ' . $required_attr . ' />';
				break;
			case 'file':
				$html .= '<input type="file" id="' . $id . '" name="inp_files[' . $id . '][]" ' . $required_attr . ' />';
				break;
			case 'hidden':
				$html .= '<input type="hidden" id="' . $id . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" />';
				break;
			case 'quantity':
				$html .= '<input type="number" min="1" step="1" id="' . $id . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . $placeholder . '" ' . $required_attr . ' />';
				break;
			default:
				$html .= '<input type="text" id="' . $id . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( (string) $value ) . '" placeholder="' . $placeholder . '" ' . $required_attr . ' />';
				break;
		}

		if ( $max_chars > 0 && in_array( $type, array( 'text', 'textarea' ), true ) ) {
			$html .= '<small class="inp-counter" data-for="' . $id . '">0/' . $max_chars . '</small>';
		}

		$html .= '</div>';
		return $html;
	}

	private static function parse_options( string $raw ): array {
		$parts = array_filter( array_map( 'trim', explode( ',', $raw ) ) );
		return array_values( $parts );
	}
}
