<?php declare(strict_types=1);


namespace Awyiss\Command\Twig;


use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;


/**
 * Removes cached compiled Twig files in a platform-independent way.
 */
class ClearCacheCommand extends Command {
	/**
	 * @inheritDoc
	 */
	public static function getDescription(): string {
		return 'Removes cached compiled twig files';
	}


	/**
	 * @inheritDoc
	 * @param \Cake\Console\Arguments $args
	 * @param \Cake\Console\ConsoleIo $io
	 * @return int
	 */
	public function execute(Arguments $args, ConsoleIo $io): int {
		$folderPath = CACHE . 'twig_view' . DS;

		$io->out('Emptying twig cache... ', 0);

		if (!is_dir($folderPath)) {
			$io->success('No cache folder found');

			return static::CODE_SUCCESS;
		}

		try {
			new Filesystem()->remove($folderPath);
			$io->success('Succeeded');

			return static::CODE_SUCCESS;
		}
		catch (IOExceptionInterface) {
			$io->error('Failed');

			return static::CODE_ERROR;
		}
	}
}
