<?php

/** @noinspection PhpIllegalPsrClassPathInspection */


declare(strict_types=1); // phpcs:ignore


use Awyiss\Command\Media\ClearCacheCommand;
use Cake\Console\ConsoleIo;
use Migrations\BaseMigration;


/**
 * Deletes all resized images, because their names contain the extension of the original, e.g. "foo-[w400].jpg.avif".
 *
 * Without the extension, "foo.jpg" and "foo.png" in the same folder wrote to the same file, so existing files can belong to the
 * wrong original. The files are created again when needed.
 */
class ClearResizedImagesForExtensionInName extends BaseMigration {
	/**
	 * Deletes the resized folders and their database records.
	 *
	 * @return void
	 */
	public function up(): void {
		new ClearCacheCommand()->run(['--type', 'resized'], $this->getIo() ?? new ConsoleIo());
	}


	/**
	 * Nothing to restore, because the deleted files are created again when needed.
	 *
	 * @return void
	 */
	public function down(): void {
	}
}
