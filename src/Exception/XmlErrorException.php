<?php

declare(strict_types=1);

namespace JMS\Serializer\Exception;

class XmlErrorException extends RuntimeException
{
    /**
     * @var \LibXMLError
     */
    private $xmlError;

    public function __construct(\LibXMLError $error)
    {
        $level = match ($error->level) {
            LIBXML_ERR_WARNING => 'WARNING',
            LIBXML_ERR_FATAL => 'FATAL',
            LIBXML_ERR_ERROR => 'ERROR',
            default => 'UNKNOWN',
        };

        parent::__construct(sprintf('[%s] %s in %s (line: %d, column: %d)', $level, $error->message, $error->file, $error->line, $error->column));

        $this->xmlError = $error;
    }

    public function getXmlError(): \LibXMLError
    {
        return $this->xmlError;
    }
}
