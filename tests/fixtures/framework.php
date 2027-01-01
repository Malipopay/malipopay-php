<?php

declare(strict_types=1);

// As much of Laravel and Symfony as the guide's examples use, to run them on a
// real message. Usage, from the web server: this file, with $example set.

namespace Illuminate\Http {
    class JsonResponse
    {
        public function __construct(public array $data = [], public int $status = 200)
        {
        }
    }
    class Request
    {
        public function getContent(): string
        {
            return (string) file_get_contents('php://input');
        }

        public function header(string $name, string $default = ''): string
        {
            return $_SERVER['HTTP_' . strtoupper(strtr($name, '-', '_'))] ?? $default;
        }
    }
}

namespace Symfony\Component\HttpFoundation {
    class JsonResponse extends \Illuminate\Http\JsonResponse
    {
    }
    class Request extends \Illuminate\Http\Request
    {
        public self $headers;

        public function __construct()
        {
            $this->headers = $this;
        }

        public function get(string $name, string $default = ''): string
        {
            return $this->header($name, $default);
        }
    }
}

namespace Symfony\Component\Routing\Annotation {
    #[\Attribute]
    class Route
    {
    }
}

namespace Symfony\Component\Messenger {
    class MessageBusInterface
    {
        public function dispatch(object $message): void
        {
            \dispatch($message);
        }
    }
}

namespace Symfony\Bundle\FrameworkBundle\Controller {
    class AbstractController
    {
        public function getParameter(string $name): string
        {
            return \config($name);
        }
    }
}

namespace App\Http\Controllers {
    class Controller
    {
    }
}

namespace {
    function config(string $name): string
    {
        return 'whsec_your_webhook_secret';
    }
    function dispatch(object $job): void
    {
        echo $job::class, ' ', json_encode($job), "\n";
    }
    function logger(): object
    {
        return new class {
            public function info(string $line): void
            {
                echo $line, "\n";
            }
        };
    }
    function response(): object
    {
        return new class {
            public function json(array $data, int $status = 200): \Illuminate\Http\JsonResponse
            {
                return new \Illuminate\Http\JsonResponse($data, $status);
            }
        };
    }

    // The merchant's own jobs and messages take the event.
    spl_autoload_register(function (string $class): void {
        if (preg_match('/^(App\\\\(?:Jobs|Message))\\\\(\w+)$/', $class, $name)) {
            eval("namespace {$name[1]}; class {$name[2]} { public function __construct(public array \$event) {} }");
        }
    });

    require __DIR__ . '/example.php';
    if (class_exists('App\Controller\MalipopayWebhookController', false)) {
        $answer = (new \App\Controller\MalipopayWebhookController())->handle(
            new \Symfony\Component\HttpFoundation\Request(),
            new \Symfony\Component\Messenger\MessageBusInterface()
        );
    } else {
        $answer = (new \App\Http\Controllers\MalipopayWebhookController())->handle(new \Illuminate\Http\Request());
    }
    http_response_code($answer->status);
}
