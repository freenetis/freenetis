<?php

namespace DeepCopy\Matcher\Doctrine;

use DeepCopy\Matcher\Matcher;
<<<<<<< HEAD
use Doctrine\Common\Persistence\Proxy;
=======
use Doctrine\Persistence\Proxy;
>>>>>>> 4fce2e3d... Added support of PHP8.1

/**
 * @final
 */
class DoctrineProxyMatcher implements Matcher
{
    /**
     * Matches a Doctrine Proxy class.
     *
     * {@inheritdoc}
     */
    public function matches($object, $property)
    {
        return $object instanceof Proxy;
    }
}
