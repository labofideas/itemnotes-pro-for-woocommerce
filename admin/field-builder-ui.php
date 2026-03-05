<?php
namespace ItemNotes_Pro;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Field_Builder_UI {
	public static function render_rows( array $fields ): void {
		$types = Field_Types::supported();
		foreach ( array_values( $fields ) as $index => $field ) {
			self::render_row( (string) $index, $field, $types );
		}
	}

	public static function render_template_row(): void {
		self::render_row(
			'__INDEX__',
			array(
				'id'                 => '',
				'label'              => '',
				'type'               => 'text',
				'required'           => 0,
				'placeholder'        => '',
				'options'            => '',
				'max_chars'          => '',
				'condition_field'    => '',
				'condition_operator' => 'equals',
				'condition_value'    => '',
				'min_qty'            => '',
				'min_subtotal'       => '',
				'user_roles'         => '',
				'variation_ids'      => '',
				'categories'         => '',
				'custom_rule'        => '',
			),
			Field_Types::supported(),
			true
		);
	}

	private static function render_row( string $key, array $field, array $types, bool $is_template = false ): void {
		$classes = $is_template ? 'inp-field-row inp-template-row' : 'inp-field-row';
		$name    = 'inp_fields[' . $key . ']';
		?>
		<tr class="<?php echo esc_attr( $classes ); ?>">
			<td><span class="inp-drag">&#9776;</span></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[id]" value="<?php echo esc_attr( $field['id'] ?? '' ); ?>" placeholder="engraving_text" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $field['label'] ?? '' ); ?>" placeholder="Engraving Text" /></td>
			<td>
				<select name="<?php echo esc_attr( $name ); ?>[type]">
					<?php foreach ( $types as $type_key => $label ) : ?>
						<option value="<?php echo esc_attr( $type_key ); ?>" <?php selected( $type_key, $field['type'] ?? 'text' ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td><input type="checkbox" name="<?php echo esc_attr( $name ); ?>[required]" value="1" <?php checked( ! empty( $field['required'] ) ); ?> /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[placeholder]" value="<?php echo esc_attr( $field['placeholder'] ?? '' ); ?>" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[options]" value="<?php echo esc_attr( $field['options'] ?? '' ); ?>" placeholder="Red,Blue,Green" /></td>
			<td><input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[max_chars]" value="<?php echo esc_attr( (string) ( $field['max_chars'] ?? '' ) ); ?>" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[condition_field]" value="<?php echo esc_attr( $field['condition_field'] ?? '' ); ?>" placeholder="engraving_enabled" /></td>
			<td>
				<select name="<?php echo esc_attr( $name ); ?>[condition_operator]">
					<option value="equals" <?php selected( 'equals', $field['condition_operator'] ?? 'equals' ); ?>>=</option>
					<option value="not_equals" <?php selected( 'not_equals', $field['condition_operator'] ?? '' ); ?>>!=</option>
					<option value="contains" <?php selected( 'contains', $field['condition_operator'] ?? '' ); ?>>contains</option>
				</select>
			</td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[condition_value]" value="<?php echo esc_attr( $field['condition_value'] ?? '' ); ?>" /></td>
			<td><input type="number" min="0" name="<?php echo esc_attr( $name ); ?>[min_qty]" value="<?php echo esc_attr( (string) ( $field['min_qty'] ?? '' ) ); ?>" /></td>
			<td><input type="number" min="0" step="0.01" name="<?php echo esc_attr( $name ); ?>[min_subtotal]" value="<?php echo esc_attr( (string) ( $field['min_subtotal'] ?? '' ) ); ?>" placeholder="100" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[user_roles]" value="<?php echo esc_attr( $field['user_roles'] ?? '' ); ?>" placeholder="customer,shop_manager" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[variation_ids]" value="<?php echo esc_attr( $field['variation_ids'] ?? '' ); ?>" placeholder="123,124" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[categories]" value="<?php echo esc_attr( $field['categories'] ?? '' ); ?>" placeholder="engraving,custom-printing" /></td>
			<td><input type="text" name="<?php echo esc_attr( $name ); ?>[custom_rule]" value="<?php echo esc_attr( $field['custom_rule'] ?? '' ); ?>" placeholder="qty>50 && role:customer" /></td>
			<td><button type="button" class="button inp-remove-row">&times;</button></td>
		</tr>
		<?php
	}
}
