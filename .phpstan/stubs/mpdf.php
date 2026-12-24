<?php
/**
 * Minimal PHPStan stubs for the optional Composer dependency mpdf/mpdf.
 * Keeps static analysis clean when mpdf/mpdf is not installed.
 */

namespace Psr\Http\Message {
    interface RequestInterface
    {
        public function getUri();
    }
}

namespace Mpdf\Container {
    interface ContainerInterface
    {
        public function get($id);
        public function has($id);
    }

    class SimpleContainer implements ContainerInterface
    {
        /** @param array<string, mixed> $services */
        public function __construct(array $services)
        {
        }

        public function get($id)
        {
        }

        public function has($id)
        {
            return false;
        }
    }
}

namespace Mpdf\Http {
    use Psr\Http\Message\RequestInterface;

    interface ClientInterface
    {
        public function sendRequest(RequestInterface $request);
    }
}

namespace Mpdf\Output {
    class Destination
    {
        public const INLINE = 'I';
        public const DOWNLOAD = 'D';
        public const FILE = 'F';
        public const STRING_RETURN = 'S';
    }
}

namespace Mpdf\PsrHttpMessageShim {
    class Stream
    {
        /** @param string|resource $body */
        public static function create($body = ''): self
        {
            return new self();
        }
    }

    class Response
    {
        public function withStatus($code, $reasonPhrase = ''): self
        {
            return $this;
        }

        public function withBody($body): self
        {
            return $this;
        }
    }
}

namespace Mpdf {
    use Mpdf\Container\ContainerInterface;

    class Mpdf
    {
        /** @param array<string, mixed> $config */
        public function __construct(array $config = [], ?ContainerInterface $container = null)
        {
        }

        public function SetBasePath(string $url): void
        {
        }

        /** @param mixed $html */
        public function WriteHTML($html, int $mode = 0, bool $init = true, bool $close = true): void
        {
        }

        public function Output(string $name = '', string $dest = ''): string
        {
            return '';
        }
    }
}
