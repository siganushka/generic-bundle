# 从 1.2 升级到 1.3

## Doctrine

- 移除 `Siganushka\GenericBundle\Utils\ExcelUtils`

  请改用 `PhpSpreadsheet` 内置实现：

  ```php
  use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

  Coordinate::stringFromColumnIndex(0);  // A
  Coordinate::stringFromColumnIndex(26); // AA
  ```

- 移除 `Siganushka\GenericBundle\Command\SchemaResortCommand`、`Siganushka\GenericBundle\Doctrine\EventListener\SchemaResortListener` 以及配置项 `siganushka_generic.doctrine.schema_resort`

  组件不再自动重排 `MySQL` 建表与删表顺序，请自行保证迁移执行顺序，例如先删除外键、再修改列、最后重建外键。

- 移除配置项 `siganushka_generic.doctrine.mapping_override` 与 `Siganushka\GenericBundle\Doctrine\EventListener\MappingOverrideListener`

  需要"抽象基类 + 具体子类"时，直接在基类上声明为映射超类：

  ```php
  use Doctrine\ORM\Mapping as ORM;

  #[ORM\MappedSuperclass]
  abstract class AbstractProduct
  {
      // ...
  }
  ```

- 移除 `Siganushka\GenericBundle\Serializer\Mapping\EntityMetadataFactory`

  序列化字段顺序不再由组件自动重排（主键前置、审计字段后置），如需固定顺序请显式配置序列化分组或 `#[SerializedName]`。

- `Siganushka\GenericBundle\Entity\Nestable` 更名为 `AbstractNestable`，且类为 `abstract`

  ```diff
  -use Siganushka\GenericBundle\Entity\Nestable;
  +use Siganushka\GenericBundle\Entity\AbstractNestable;

  -class Category extends Nestable
  +class Category extends AbstractNestable
  ```

- `Siganushka\GenericBundle\DependencyInjection\Compiler\RemoveByDependencyMappingPass` 移除，由 `DependencyCheckPass` 取代，仅在自定义注册过该编译 `pass` 时需要调整

## 分页

- `Siganushka\GenericBundle\Decorator\DecoratingKnpPaginator` 标记 `@deprecated`，将在 2.0 移除

  新代码请注入 `PageQueryDto` 并显式传参：

  ```diff
  -$pagination = $paginator->paginate($query);
  +$pagination = $paginator->paginate($query, $page->page, $page->size);
  ```

  分页参数名统一为 `size`，`DecoratingKnpPaginator` 仍然兼容 `limit` 与 `size` 两种写法，并将条数截断到 100 条以内。

## CRUD

- `isGrantedForOperation()` 需显式传入实体参数

  ```diff
  -protected function isGrantedForOperation(string $operation): bool
  +protected function isGrantedForOperation(string $operation, ?object $entity): bool
  ```

  集合查询（`LIST`）没有具体实体，`$entity` 为 `null`。

- `{id}` 路由默认不再有格式约束，如需限制请显式声明，例如 `#[Route('/users', requirements: ['id' => Requirement::UUID_V7])]`
- `Web` 表单校验失败由返回 `200` 改为返回 `422`
- 按钮默认优先级调整为 `-1024`，表单按钮顺序可能与之前不同

## 安全

- `Siganushka\GenericBundle\Security\Http\MockAuthenticator` 更名为 `Siganushka\GenericBundle\Security\Http\Authenticator\MockAuthenticator`
- 服务 `siganushka_generic.security.mock_authenticator` 的定义改为 `abstract`，仅用于继承复用
