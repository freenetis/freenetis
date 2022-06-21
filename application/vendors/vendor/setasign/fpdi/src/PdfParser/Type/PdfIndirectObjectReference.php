<?php
<<<<<<< HEAD
=======

>>>>>>> 4fce2e3d... Added support of PHP8.1
/**
 * This file is part of FPDI
 *
 * @package   setasign\Fpdi
<<<<<<< HEAD
 * @copyright Copyright (c) 2019 Setasign - Jan Slabon (https://www.setasign.com)
=======
 * @copyright Copyright (c) 2020 Setasign GmbH & Co. KG (https://www.setasign.com)
>>>>>>> 4fce2e3d... Added support of PHP8.1
 * @license   http://opensource.org/licenses/mit-license The MIT License
 */

namespace setasign\Fpdi\PdfParser\Type;

/**
 * Class representing an indirect object reference
<<<<<<< HEAD
 *
 * @package setasign\Fpdi\PdfParser\Type
=======
>>>>>>> 4fce2e3d... Added support of PHP8.1
 */
class PdfIndirectObjectReference extends PdfType
{
    /**
     * Helper method to create an instance.
     *
     * @param int $objectNumber
     * @param int $generationNumber
     * @return self
     */
    public static function create($objectNumber, $generationNumber)
    {
<<<<<<< HEAD
        $v = new self;
=======
        $v = new self();
>>>>>>> 4fce2e3d... Added support of PHP8.1
        $v->value = (int) $objectNumber;
        $v->generationNumber = (int) $generationNumber;

        return $v;
    }

    /**
     * Ensures that the passed value is a PdfIndirectObject instance.
     *
     * @param mixed $value
     * @return self
     * @throws PdfTypeException
     */
    public static function ensure($value)
    {
        return PdfType::ensureType(self::class, $value, 'Indirect reference value expected.');
    }

    /**
     * The generation number.
     *
     * @var int
     */
    public $generationNumber;
}
