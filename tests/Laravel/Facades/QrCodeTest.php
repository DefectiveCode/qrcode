<?php

declare(strict_types=1);

namespace DefectiveCode\QrCode\Tests\Laravel\Facades;

use UnitEnum;
use ReflectionClass;
use ReflectionMethod;
use ReflectionParameter;
use Illuminate\Support\Collection;
use DefectiveCode\QrCode\DataTypes;
use DefectiveCode\QrCode\Generator;
use DefectiveCode\QrCode\Laravel\Facades\QrCode;
use DefectiveCode\QrCode\Tests\Laravel\TestCase;

class QrCodeTest extends TestCase
{
    public function testItDocumentsEveryPublicGeneratorMethodAndBuiltInDataTypeAsReflected(): void
    {
        $methods = collect((new ReflectionClass(Generator::class))->getMethods(ReflectionMethod::IS_PUBLIC))
            ->reject(fn (ReflectionMethod $method) => $method->getName() === '__call')
            ->mapWithKeys(fn (ReflectionMethod $method) => [$method->getName() => $this->signature($method, $this->type((string) $method->getReturnType()))]);
        $types = $this->documented(QrCode::class)->except($methods->keys()->all());

        $this->assertSame($methods->all(), $this->documented(QrCode::class)->only($methods->keys()->all())->all());
        $this->assertEqualsCanonicalizing(array_keys(DataTypes::TYPES), $types->keys()->map(strtolower(...))->all());
        $this->assertSame($types->map(fn (string $signature, string $name) => $this->signature(new ReflectionMethod((string) DataTypes::named($name), '__construct'), 'HtmlString|null|string'))->all(), $types->all());
        $this->assertSame($types->all(), $this->documented(Generator::class)->all());
    }

    public function testItResolvesAFreshGeneratorOnEveryCall(): void
    {
        $this->assertNotSame(QrCode::getFacadeRoot(), QrCode::getFacadeRoot());
    }

    /**
     * @param  class-string  $class
     * @return Collection<string, string>
     */
    protected function documented(string $class): Collection
    {
        preg_match_all('/@method (?:static )?(\S+) (\w+)\((.*)\)$/m', (string) (new ReflectionClass($class))->getDocComment(), $tags, PREG_SET_ORDER);

        return collect($tags)->mapWithKeys(fn (array $tag) => [$tag[2] => $this->type($tag[1]).'('.collect($this->parameters($tag[3]))->map(fn (string $parameter) => $this->parameter($parameter))->implode(', ').')']);
    }

    /**
     * @return list<string>
     */
    protected function parameters(string $list): array
    {
        $flat = (string) preg_replace('/(?<g><(?:[^<>{}]++|(?&g))*>|\{(?:[^<>{}]++|(?&g))*\})/', '', $list);

        return $flat === '' ? [] : explode(', ', $flat);
    }

    protected function parameter(string $parameter): string
    {
        preg_match('/^(\S+) \$(\w+)(?: = (.+))?$/', $parameter, $parts);

        return $this->type($parts[1] ?? '').' $'.($parts[2] ?? '').(isset($parts[3]) ? " = {$parts[3]}" : '');
    }

    protected function signature(ReflectionMethod $method, string $return): string
    {
        return $return.'('.collect($method->getParameters())->map(fn (ReflectionParameter $parameter) => $this->type((string) $parameter->getType()).' $'.$parameter->getName().($parameter->isDefaultValueAvailable() ? ' = '.$this->default($parameter->getDefaultValue()) : ''))->implode(', ').')';
    }

    protected function type(string $type): string
    {
        return collect(explode('|', $type))
            ->flatMap(fn (string $part) => str_starts_with($part, '?') ? [substr($part, 1), 'null'] : [$part])
            ->map(fn (string $part) => match ($part) {
                'self' => 'Generator',
                'list' => 'array',
                default => class_basename($part),
            })
            ->sort()
            ->implode('|');
    }

    protected function default(mixed $value): string
    {
        return match (true) {
            $value instanceof UnitEnum => class_basename($value).'::'.$value->name,
            $value === [] => '[]',
            $value === null, is_bool($value) => strtolower(var_export($value, true)),
            default => var_export($value, true),
        };
    }
}
