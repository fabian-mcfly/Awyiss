<?php declare(strict_types=1);


namespace Customer\Model\Enum;


use Awyiss\Model\Enum\PageRoleEnumInterface;
use Awyiss\Model\Trait\PageRoleEnumTrait;
use Cake\Database\Type\EnumLabelInterface;


/**
 * PageRole Enum
 */
enum PageRole: int implements EnumLabelInterface, PageRoleEnumInterface {
	use PageRoleEnumTrait;


	case Page = 1;
	case Newsletter = 2;
	case Newscategory = 3;
	case News = 4;
	case Product = 5;
}
