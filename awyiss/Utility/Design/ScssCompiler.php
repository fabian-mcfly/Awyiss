<?php declare(strict_types=1);


namespace Awyiss\Utility\Design;


use Awyiss\Awyiss;
use Awyiss\Core\App;
use Awyiss\Utility\Content\ColumnSystem\AwyissColumnSystem;
use Awyiss\Utility\Inflector;
use Cake\Core\Configure;
use Cake\Log\Log;
use Exception;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ScssPhp\ScssPhp\CompilationResult;
use ScssPhp\ScssPhp\Compiler;
use ScssPhp\ScssPhp\OutputStyle;
use ScssPhp\ScssPhp\Value\SassString;
use ScssPhp\ScssPhp\ValueConverter;
use SplFileInfo;


/**
 * Handles SCSS to CSS compilation using ScssPhp.
 */
class ScssCompiler {
	/**
	 * @var \ScssPhp\ScssPhp\Compiler
	 */
	protected static Compiler $compiler;
	/**
	 * Whether to show compile exceptions
	 *
	 * @var bool $showExceptions
	 */
	protected static bool $showExceptions = false;


	/**
	 * Discovers all .scss files in a given realm and returns an array of ScssFilesCollection objects.
	 * Main files are ones that do not start with an underscore.
	 *
	 * @param string|null $realm The realm to be searched. This can be either Awyiss::REALM_FRONTEND or Awyiss::REALM_BACKEND.
	 * @return array{string: \Awyiss\Utility\Design\ScssFilesCollection} An associative array where the keys are folder paths
	 *  and the values are ScssFilesCollection objects containing all .scss files and the latest file modification time.
	 * @throws InvalidArgumentException If the given realm is not valid.
	 */
	public static function discoverRealmFiles(?string $realm): array {
		// Get the list of valid realms
		$realms = Awyiss::getRealms();

		// Check if the given realm is valid. If not, throw an exception.
		if (!in_array($realm, $realms)) {
			throw new InvalidArgumentException(sprintf('The given realm `%s` is invalid.', $realm));
		}

		// Initialize the array of realm folders
		$realmFolders = Configure::read('App.paths.assets');
		$realmFolders = $realmFolders[ $realm ] ?? [];

		// Initialize the array of realm files
		$realmFiles = [];
		// For each realm folder, discover the SCSS files and add them to the realm files array
		foreach ($realmFolders as $folderPath) {
			$realmFiles[ $folderPath ] = static::discoverFiles($folderPath . 'scss');
		}

		// Return the array of realm files
		return $realmFiles;
	}


	/**
	 * Discovers all files in a given directory and returns a ScssFilesCollection object.
	 * Main files are ones that do not start with an underscore.
	 *
	 * @param string $folderPath The path to the directory to be searched.
	 * @return \Awyiss\Utility\Design\ScssFilesCollection A ScssFilesCollection object containing all .scss files
	 *  and the latest file modification time.
	 */
	public static function discoverFiles(string $folderPath): ScssFilesCollection {
		// Create a new ScssFilesCollection object.
		$filesCollection = new ScssFilesCollection($folderPath);

		// Check if the given directory exists. If not, return the empty ScssFilesCollection object.
		if (!is_dir($folderPath)) {
			return $filesCollection;
		}

		// Set the extension to the last directory in folderPath
		$extension = basename($folderPath);

		// Create a RecursiveDirectoryIterator and a RecursiveIteratorIterator to traverse the directory.
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folderPath));
		$files = [];
		/**
		 * Iterate over each file in the directory.
		 *
		 * @var \SplFileInfo $file
		 */
		foreach ($iterator as $file) {
			// If the file is of the same type as the directory name, add it to the ScssFilesCollection object.
			if ($file->isFile() && $file->getExtension() === $extension) {
				$files[] = $file;
			}
		}

		// Sort files by filename
		usort($files, fn(SplFileInfo $a, SplFileInfo $b) => strnatcasecmp($a->getRealPath(), $b->getRealPath()));

		// Add each file to the ScssFilesCollection object.
		foreach ($files as $file) {
			$filesCollection->addFile($file);
		}

		// Return the ScssFilesCollection object.
		return $filesCollection;
	}


	/**
	 * Compiles the SCSS files into CSS.
	 *
	 * @param \Awyiss\Utility\Design\ScssFilesCollection $files A collection of SCSS files to be compiled.
	 * @param string $basePath The base path for the SCSS files.
	 * @param array $vars An array of variables to be passed to the SCSS compiler.
	 * @param bool $returnCss If true, returns the compiled CSS content; otherwise, writes it to the file system.
	 * @return array|null An array of compiled CSS content if $returnCss is true, null if no files are found or
	 *  if the CSS files are newer than the SCSS files.
	 * @throws \ScssPhp\ScssPhp\Exception\SassException
	 */
	public static function compile(ScssFilesCollection $files, string $basePath, array $vars = [], bool $returnCss = false): ?array {
		// If no files are found, return null.
		if (!$files->getFiles()) {
			return null;
		}

		/** @var class-string<\Awyiss\Utility\Design\ScssVariableProvider> $className */
		$scssVariableProviderClass = App::className('ScssVariableProvider', 'Utility/Design');
		$scssVariableProvider = new $scssVariableProviderClass(Configure::read('Design'));

		// Compile all main files from the ScssFilesCollection object
		$compiledCss = [];
		foreach ($files->getMainFiles() as $file) {
			$scssVariableProvider->setScssFiles([$file->getPathname()]);

			$internalVariables = $scssVariableProvider->getInternalVariables();
			$includeColumnSystem = isset($internalVariables['includeColumnSystem'])
				&& $internalVariables['includeColumnSystem']->getValue() === true;
			$includeNewsletterColumnSystem = isset($internalVariables['includeNewsletterColumnSystem'])
				&& $internalVariables['includeNewsletterColumnSystem']->getValue() === true;

			$compiledCss[] = self::compileScss(
				$file,
				$basePath,
				$vars,
				$returnCss,
				$includeColumnSystem,
				$includeNewsletterColumnSystem,
			);
		}

		// Return the compiled CSS content
		return $compiledCss;
	}


	/**
	 * Compiles SCSS files in multiple folders into CSS.
	 *
	 * @param array<string, \Awyiss\Utility\Design\ScssFilesCollection> $folders An associative array where the keys are folder paths
	 *  and the values are ScssFilesCollection objects.
	 * @param array $vars An array of variables to be passed to the SCSS compiler. Defaults to an empty array.
	 * @param bool $returnCss If true, returns the compiled CSS content; otherwise, writes it to the file system. Defaults to false.
	 * @return array An associative array where the keys are folder paths and the values are the results of the compilation.
	 *  If $returnCss is true, the values are arrays of compiled CSS content; otherwise, they are null.
	 * @throws \ScssPhp\ScssPhp\Exception\SassException
	 */
	public static function compileFolders(array $folders, array $vars = [], bool $returnCss = false): array {
		$return = [];

		foreach ($folders as $folderPath => $files) {
			// If the value is not an instance of ScssFilesCollection, skip it.
			if (!$files instanceof ScssFilesCollection) {
				continue;
			}

			// Compile the SCSS files in the folder and store the result in the return array.
			$return[ $folderPath ] = static::compile($files, $folderPath, $vars, $returnCss);
		}

		// Return the array of compilation results.
		return $return;
	}


	/**
	 * Sets whether to show exceptions during SCSS compilation.
	 *
	 * @param bool $showExepctions If true, exceptions during SCSS compilation are shown; otherwise, they are not shown.
	 * @return void
	 */
	public static function showExceptions(bool $showExepctions): void {
		static::$showExceptions = $showExepctions;
	}


	/**
	 * @return \ScssPhp\ScssPhp\Compiler
	 */
	protected static function getCompiler(): Compiler {
		// If the compiler is not instantiated, create a new instance and configure it.
		if (!isset(static::$compiler)) {
			static::$compiler = new Compiler();

			// Set the output style to expanded by default.
			static::$compiler->setOutputStyle(OutputStyle::EXPANDED);
		}

		return static::$compiler;
	}


	/**
	 * Performs the compilation of SCSS files into CSS.
	 *
	 * @param \SplFileInfo $file
	 * @param string $basePath
	 * @param array $vars The variables to be passed to the SCSS compiler.
	 * @param bool $returnCss If true, returns the compiled CSS content; otherwise, writes it to the file system.
	 * @param bool $includeColumnSystem
	 * @param bool $includeNewsletterColumnSystem
	 * @return \ScssPhp\ScssPhp\CompilationResult|string|false
	 * @throws \ScssPhp\ScssPhp\Exception\SassException
	 * @throws \Exception
	 */
	public static function compileScss(
		SplFileInfo $file,
		string $basePath,
		array $vars,
		bool $returnCss,
		bool $includeColumnSystem = false,
		bool $includeNewsletterColumnSystem = false
	): CompilationResult|string|false {
		// Make sure it's a .scss file.
		if ($file->getExtension() !== 'scss') {
			throw new InvalidArgumentException(sprintf('The file `%s` is not a valid SCSS file.', $file->getBasename()));
		}

		if (!file_exists($file->getPathname())) {
			throw new InvalidArgumentException(sprintf('The SCSS file `%s` does not exist.', $file->getBasename()));
		}

		// Normalize variables
		if ($vars) {
			$vars = static::normalizeVariables($vars);
		}

		// Instantiate the SCSS compiler and configure it.
		$scssCompiler = static::getCompiler();

		// Set import paths and variables for the compilation process.
		$scssCompiler->setImportPaths(dirname($file->getPathname()));
		$scssCompiler->replaceVariables(array_map(function ($value) {
			if ($value === '') {
				return new SassString('');
			}

			if (is_string($value) && str_starts_with($value, 'clamp(')) {
				return new SassString($value);
			}

			return ValueConverter::parseValue((string)$value);
		}, $vars));

		// Set the css file path based on the scss file
		$cssFilename = substr($file->getFilename(), 0, -4) . 'css';

		// Replace 'scss' with 'css' in the file path to get the css folder path
		$cssFolderPath = rtrim(str_replace($basePath . 'scss', $basePath . 'css', $file->getPath()), DS) . DS;

		static::$compiler->addVariables([
			'awyissVersion' => ValueConverter::fromPhp(Awyiss::VERSION),
			'awyissVersionMajor' => ValueConverter::fromPhp(explode('.', Awyiss::VERSION)[0]),
			'awyissVersionName' => ValueConverter::fromPhp(Inflector::dasherize(Awyiss::VERSION_NAME)),
		]);

		$sourceRoot = '..' . DS;
		$subDir = trim(substr($cssFolderPath, strlen($basePath)), DS);
		if (str_contains($subDir, DS)) {
			$directoryCount = substr_count($subDir, DS);
			$sourceRoot .= str_repeat('..' . DS, $directoryCount);
		}

		// Set the source map options if the CSS content is not returned.
		if (!$returnCss) {
			static::$compiler->setSourceMap(Compiler::SOURCE_MAP_FILE);

			static::$compiler->setSourceMapOptions([
				// Relative url path of .css file
				'sourceMapURL' => $cssFilename . '.map',
				// Difference between file & url locations, removed from ALL source files in .map
				'sourceMapFilename' => $cssFilename,
				'sourceMapBasepath' => $basePath,
				'sourceRoot' => $sourceRoot,
			]);
		}
		else {
			static::$compiler->setSourceMap(Compiler::SOURCE_MAP_NONE);
		}

		// Collect the column systems that should be embedded, each with its own custom property prefix so
		// that the Contents and NewsletterContents column systems can be included simultaneously without
		// their `:root` variable declarations overwriting each other.
		$columnSystemsToInclude = [];

		if ($includeColumnSystem) {
			/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $contentColumnSystemClassName */
			$contentColumnSystemClassName = Configure::read(
				'Awyiss.Contents.Backend.columnSystem.className',
				AwyissColumnSystem::class,
			);

			$columnSystemsToInclude[] = [
				'layerName' => 'columnSystem',
				'className' => $contentColumnSystemClassName,
				'maxColumns' => (int)Configure::read('Awyiss.Contents.Backend.columnSystem.maxColumns', 5),
				'variablePrefix' => '',
			];
		}

		if ($includeNewsletterColumnSystem) {
			/** @var class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $newsletterColumnSystemClassName */
			$newsletterColumnSystemClassName = Configure::read(
				'Awyiss.NewsletterContents.Backend.columnSystem.className',
				AwyissColumnSystem::class,
			);

			$columnSystemsToInclude[] = [
				'layerName' => 'newsletterColumnSystem',
				'className' => $newsletterColumnSystemClassName,
				'maxColumns' => (int)Configure::read('Awyiss.NewsletterContents.Backend.columnSystem.maxColumns', 4),
				'variablePrefix' => 'newsletter',
			];
		}

		$fileContents = '';

		// The `pre` files (e.g. shared helper functions/mixins) are embedded unwrapped, since Sass does not
		// allow `@function`/`@mixin` declarations to be nested within a `@layer` block.
		foreach ($columnSystemsToInclude as $columnSystem) {
			$filePaths = $columnSystem['className']::getScssFilePaths();

			foreach ($filePaths['pre'] ?? [] as $preFilePath) {
				$scssCompiler->addImportPath(dirname($preFilePath));
				$fileContents .= file_get_contents($preFilePath) . PHP_EOL;
			}
		}

		try {
			$fileContents .= file_get_contents($file->getPathname());

			// The `post` files (the column system's actual selector output) are embedded wrapped in their own
			// cascade layer, together with the column system's own locally scoped Sass variables.
			foreach ($columnSystemsToInclude as $columnSystem) {
				$filePaths = $columnSystem['className']::getScssFilePaths();

				$fileContents .= static::buildColumnSystemLayer(
					$columnSystem['layerName'],
					$columnSystem['className'],
					$columnSystem['maxColumns'],
					$columnSystem['variablePrefix'],
					$filePaths['post'] ?? [],
				);
			}

			$compilationResult = $scssCompiler->compileString($fileContents, $file->getPathname());

			if ($returnCss) {
				// If caller requests the CSS content, return it directly.
				return $compilationResult->getCss();
			}
			else {
				// Check if the directory exists, if not create it.
				if (!is_dir($cssFolderPath)) {
					mkdir($cssFolderPath, 0755, true);
				}

				// Write the compiled CSS content and the source map to the file system.
				file_put_contents($cssFolderPath . $cssFilename, $compilationResult->getCss());
				file_put_contents($cssFolderPath . $cssFilename . '.map', $compilationResult->getSourceMap());

				// If a minified version of the compiled file exists, remove it
				$minifiedCssFilename = substr($cssFilename, 0, -4) . '.min.css';
				if (file_exists($cssFolderPath . $minifiedCssFilename)) {
					unlink($cssFolderPath . $minifiedCssFilename);
				}
			}
		}
		catch (Exception $ex) {
			// Write the debug log
			Log::error('Cannot compile SCSS file `' . $file->getBasename() . '`: ' . $ex->getMessage());

			// If caller requests to show exceptions, handle the exception accordingly.
			if (static::$showExceptions) {
				// If debug is enabled, throw the exception.
				if (Configure::read('debug')) {
					throw $ex;
				}

				// Otherwise show a short message.
				echo 'Cannot compile SCSS file `' . $file->getBasename() . '`';
			}

			return false;
		}

		// Return the compilation result.
		return $compilationResult;
	}


	/**
	 * Wraps a column system's `post` SCSS files, together with its locally scoped Sass variables, in a CSS cascade layer.
	 *
	 * The variables are declared directly within the layer block (instead of as global compiler variables), so that
	 * the Contents and NewsletterContents column systems can be included simultaneously, each with its own widths,
	 * indents, margin and maximum columns, without their values overwriting each other.
	 *
	 * @param string $layerName The name of the CSS cascade layer the column system should be wrapped in.
	 * @param class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $columnSystemClassName
	 * @param int $maxColumns The maximum denominator to generate columns for.
	 * @param string $variablePrefix The prefix for the `columnWidth`/`columnIndent` custom property names. Empty for none.
	 * @param array<string> $filePaths The `post` SCSS file paths of the column system.
	 * @return string The generated SCSS source.
	 */
	protected static function buildColumnSystemLayer(
		string $layerName,
		string $columnSystemClassName,
		int $maxColumns,
		string $variablePrefix,
		array $filePaths
	): string {
		$scssCompiler = static::getCompiler();

		$layerContents = static::getColumnSystemVariablesScss($columnSystemClassName, $maxColumns, $variablePrefix);

		foreach ($filePaths as $filePath) {
			$scssCompiler->addImportPath(dirname($filePath));
			$layerContents .= file_get_contents($filePath) . PHP_EOL;
		}

		return sprintf('@layer %s {' . PHP_EOL . '%s' . '}' . PHP_EOL, $layerName, $layerContents);
	}


	/**
	 * Returns the Sass variable declarations for a column system, to be embedded directly into the generated stylesheet.
	 *
	 * For prefixed column systems (e.g. the newsletter column system), the `$columnMargin` and `$singleColumnBreakpoint`
	 * variables used by the column system's templates are reassigned to their prefixed counterparts (e.g.
	 * `$newsletterColumnMargin`/`$newsletterSingleColumnBreakpoint`), which default to the regular variables in
	 * `_variables.scss` but can be overridden independently. Since this happens after the regular column system's
	 * layer has already been embedded, it does not affect the regular column system's computed values.
	 *
	 * @param class-string<\Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface> $columnSystemClassName
	 * @param int $maxColumns The maximum denominator to generate columns for.
	 * @param string $variablePrefix The prefix for the `columnWidth`/`columnIndent`/`columnMargin` custom property names.
	 *  Empty for none.
	 * @return string
	 */
	protected static function getColumnSystemVariablesScss(string $columnSystemClassName, int $maxColumns, string $variablePrefix): string {
		/** @var \Awyiss\Utility\Content\ColumnSystem\ColumnSystemInterface $columnSystemClassName */
		$columnSystemClassName::setMaxDenominator($maxColumns);

		$widthVariableName = $variablePrefix !== '' ? $variablePrefix . 'ColumnWidth' : 'columnWidth';
		$indentVariableName = $variablePrefix !== '' ? $variablePrefix . 'ColumnIndent' : 'columnIndent';
		$marginVariableName = $variablePrefix !== '' ? $variablePrefix . 'ColumnMargin' : 'columnMargin';

		$variablesScss = '$columnSystem:' . static::toSassString($columnSystemClassName::getName()) . ';' . PHP_EOL
			. '$columnWidths:' . static::columnsToSassList($columnSystemClassName::getColumnWidths()) . ';' . PHP_EOL
			. '$columnIndents:' . static::columnsToSassList($columnSystemClassName::getColumnIndents()) . ';' . PHP_EOL
			. '$maxColumns:' . $columnSystemClassName::getMaxDenominator() . ';' . PHP_EOL
			. '$columnWidthVariableName:' . static::toSassString($widthVariableName) . ';' . PHP_EOL
			. '$columnIndentVariableName:' . static::toSassString($indentVariableName) . ';' . PHP_EOL
			. '$columnMarginVariableName:' . static::toSassString($marginVariableName) . ';' . PHP_EOL
		;

		if ($variablePrefix !== '') {
			$variablesScss .= '$columnMargin:$' . $variablePrefix . 'ColumnMargin;' . PHP_EOL
				. '$singleColumnBreakpoint:$' . $variablePrefix . 'SingleColumnBreakpoint;' . PHP_EOL
			;
		}

		return $variablesScss;
	}


	/**
	 * Converts a list of columns into a Sass list of maps, as consumed by the column system SCSS templates.
	 *
	 * @param array<string, \Awyiss\Utility\Content\ColumnSystem\ColumnInterface> $columns
	 * @return string
	 */
	protected static function columnsToSassList(array $columns): string {
		if (!$columns) {
			return '()';
		}

		$items = [];
		foreach ($columns as $column) {
			$items[] = sprintf(
				'(class: %s, numerator: %d, denominator: %d, percentage: %s)',
				static::toSassString($column->getCssClass()),
				$column->getNumerator(),
				$column->getDenominator(),
				static::toSassNumber($column->getFactor() * 100),
			);
		}

		return '(' . implode(', ', $items) . ')';
	}


	/**
	 * Converts a string into a quoted Sass string literal.
	 *
	 * @param string $value
	 * @return string
	 */
	protected static function toSassString(string $value): string {
		return "'" . str_replace("'", "\\'", $value) . "'";
	}


	/**
	 * Converts a float into a Sass number literal without floating point artifacts.
	 *
	 * @param float $value
	 * @return string
	 */
	protected static function toSassNumber(float $value): string {
		$formatted = rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');

		return $formatted === '' ? '0' : $formatted;
	}


	/**
	 * Normalizes SCSS variables by transforming PHP values into SCSS-compatible format.
	 *
	 * This method processes variables in three ways:
	 * 1. Scalar values: Appends corresponding unit values (e.g., 'fontSize' + 'fontSizeUnit')
	 * 2. Array values without 'font' key: Joins array elements with spaces
	 * 3. Font arrays: Extracts font name and wraps it in SCSS inspect() function
	 *
	 * Variables ending with 'Unit' are skipped as they are used to append units to other variables.
	 *
	 * @param array $variables
	 * @return array
	 */
	public static function normalizeVariables(array $variables): array {
		$normalizedVariables = [];

		foreach ($variables as $key => $value) {
			if (str_ends_with($key, 'Unit')) {
				continue;
			}

			if (!is_array($value)) {
				$normalizedVariables[ $key ] = $value;

				if (!empty($value) && isset($variables[ $key . 'Unit' ])) {
					$normalizedVariables[ $key ] .= $variables[ $key . 'Unit' ];
				}

				continue;
			}

			if (!isset($value['font'])) {
				$normalizedVariables[ $key ] = implode(' ', $value);
				continue;
			}

			$normalizedVariables[ $key ] = !empty($value['font']['name']) ? 'inspect(' . $value['font']['name'] . ')' : '';
		}

		return $normalizedVariables;
	}
}
