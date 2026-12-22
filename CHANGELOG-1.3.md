# 更新日志

## 1.3.0 (2026-12-22)

### 新增

- `QueryFilter` 属性与 `GenericEntityRepository::createCriteriaFromDto()`，将查询参数 `DTO` 转换为 `Doctrine` 的 `Criteria`
  - 支持 `EQ`、`NEQ`、`LT`、`LTE`、`GT`、`GTE`、`IN`、`NIN`、`CONTAINS`、`MEMBER_OF`、`STARTS_WITH`、`ENDS_WITH` 表达式
  - `IN`、`NIN` 支持标量入参，`?foo=bar` 与 `?foo[]=bar` 行为一致
  - 新增 `forceOnNull` 参数，控制空值是否参与 `NULL` 查询
  - 支持 `when` 回调动态决定字段是否参与查询
- `MapPageQuery` 属性与 `PageQueryValueResolver`，控制器注入 `PageQueryDto` 时自动解析页码与条数，默认参数名为 `page`、`size`，条数上限默认 100
- 实体生命周期事件：`EntityBeforeCreateEvent`、`EntityCreatedEvent`、`EntityBeforeUpdateEvent`、`EntityUpdatedEvent`、`EntityBeforeDeleteEvent`、`EntityDeletedEvent`，事件名由 `事件类::getName(实体类::class)` 生成
- `NestableInterface` 契约，用于约束嵌套实体
- `request_format` 配置，可按路径强制指定请求格式
- 集合表单前端事件：`before-add`、`added`、`before-delete`、`deleted`

### 变更

- `QueryFilter` 调整为不可重复属性
- `CRUD` 写操作表单校验失败统一返回 `422`
- `CRUD` 路由 `{id}` 的数字约束改为 opt-in，默认不再限制为 `\d+`
- `CRUD` 按钮默认优先级调整为 `-1024`，表单按钮顺序可能与之前不同
- `isGrantedForOperation()` 需显式传入实体参数，集合查询时该参数为 `null`
- `configureCrud()` 的 `entityForm` 参数改为可选
- `createQueryBuilderWithOrderBy()` 支持 `SortDirection` 枚举，兼容 `doctrine/orm` > 3.7.0
- `ClassUtils::getRealClass()` 支持直接传入对象
- `MoneyTypeExtension` 注入 `translator`，货币名称可按当前语言翻译
- 分页页码与条数做下限收紧，均不小于 1

### 弃用

- `Siganushka\GenericBundle\Decorator\DecoratingKnpPaginator`，改用 `MapPageQuery` 与 `PageQueryDto`，将在 2.0 移除

### 移除

- `Siganushka\GenericBundle\Utils\ExcelUtils`
- `Siganushka\GenericBundle\Command\SchemaResortCommand` 与 `Doctrine\EventListener\SchemaResortListener`
- `Siganushka\GenericBundle\Serializer\Mapping\EntityMetadataFactory`
- `Siganushka\GenericBundle\Doctrine\EventListener\MappingOverrideListener`
- `Siganushka\GenericBundle\DependencyInjection\Compiler\RemoveByDependencyMappingPass`，由 `DependencyCheckPass` 取代
- 配置项 `siganushka_generic.doctrine.schema_resort` 与 `siganushka_generic.doctrine.mapping_override`
- `Siganushka\GenericBundle\Entity\Nestable` 更名为 `AbstractNestable`
- `Siganushka\GenericBundle\Security\Http\MockAuthenticator` 更名为 `Security\Http\Authenticator\MockAuthenticator`

### 修复

- `DeletableFilter` 使用实体列名生成过滤条件，支持自定义列名
- `NestableListener` 对已自行配置关联的实体不再重复映射
- 组合查询过滤对非对象值的守卫
- 单实体导出序列化配置时不再清空整个序列化目录
- `Twig` 的 `highlight` 过滤器正确转义 `HTML` 与正则分隔符
- `CRUD` 的 `new` 路由优先于 `item` 路由匹配
- 关闭事务时写操作不刷新，以及重复 `flush` 的问题
- `MockAuthenticator` 对空标识符的校验
- 实体事件名解析支持 `Doctrine` 代理类
- 继承与 `Embeddable` 组合时列名重复定义
- 分页数据序列化时重置条目键
- 嵌套实体查询后代时避免循环内 `array_merge`
- 兼容 `Symfony` 8.2 的独立 `AssetMapperBundle`
