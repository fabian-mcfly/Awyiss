<?php declare(strict_types=1);


namespace Awyiss\Configuration\ConfigOptions;


use Awyiss\Awyiss;
use Awyiss\Configuration\AbstractConfigOptions;
use Awyiss\Configuration\ConfigOption;
use Awyiss\Configuration\ConfigOptions\Trait\TableFieldsTrait;
use Awyiss\Configuration\ConfigOptionType;
use Awyiss\Core\App;
use Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface;


/**
 * Provides all configuration options for the NewsletterContents scope.
 */
class NewsletterContentsConfigOptions extends AbstractConfigOptions {
	use TableFieldsTrait;


	/**
	 * @inheritDoc
	 */
	public function initializeConfigOptions(): void {
		$this->add(Awyiss::REALM_BACKEND, [
			'columnSystem' => [
				new ConfigOption(
					defaultValue: '\Awyiss\Utility\Content\ColumnSystem\TableColumnSystem',
					identifier: 'className',
					localizable: false,
					nullable: false,
					type: ConfigOptionType::ListKey,
					values: $this->getColumnSystemClasses(...),
				),
				new ConfigOption(
					defaultValue: 4,
					identifier: 'maxColumns',
					localizable: false,
					nullable: false,
					type: ConfigOptionType::Integer,
				),
			],
			'overview' => [
				'columnView' => [
					new ConfigOption(
						defaultValue: true,
						identifier: 'enabled',
						localizable: false,
						nullable: false,
						personalizable: true,
						type: ConfigOptionType::Bool,
					),
				],
				new ConfigOption(
					defaultValue: [
						'newsletterContentTemplateId',
						'columnWidth',
						'columnIndent',
					],
					identifier: 'displayedFields',
					localizable: false,
					personalizable: true,
					type: ConfigOptionType::ValueCollection,
					values: function () {
						$fields = $this->getTableFields();

						unset($fields['id']);

						return $fields;
					},
				),
			],
		]);
	}


	/**
	 * @return array<class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface>, string>
	 */
	protected function getColumnSystemClasses(): array {
		$classes = [];

		/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $class */
		$foundClasses = App::classes(
			'*',
			'Utility/Content/ColumnSystem',
			'ColumnSystem',
			ColumnSystemInterface::class,
			blocklistedClassNames: ['BackendColumnSystem']
		);
		foreach ($foundClasses as $class) {
			$classes[ $class ] = $class::getName();
		}

		return $classes;
	}
}
