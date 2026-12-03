<script module lang="ts">
  import { index } from '@/routes/products';

  export const layout = {
    breadcrumbs: [
      {
        title: 'Productos',
        href: index.url(),
      },
    ],
  };
</script>

<script lang="ts">
  import { Link, router, useForm } from '@inertiajs/svelte';
  import ProductController from '@/actions/App/Http/Controllers/ProductController';
  import AppHead from '@/components/AppHead.svelte';
  import SortSelect from '@/components/SortSelect.svelte';
  import { cleanPageUrl, cn } from '@/lib/utils';
  import { table } from '@/lib/variants';
  import type { LaravelPaginator } from '@/types/paginate';
  import type { Product } from '@/types/product';
  import type { Sort, SortOption } from '@/types/ui';

  type Props = {
    products: LaravelPaginator<Product>;
    sort: Sort;
  };
  let { products, sort }: Props = $props();

  const form = useForm();

  const sortOptions: SortOption[] = [
    { value: 'codigo:desc', label: 'Código ↓' },
    { value: 'codigo:asc', label: 'Código ↑' },
    { value: 'descripcion:asc', label: 'Descripción A-Z' },
    { value: 'descripcion:desc', label: 'Descripción Z-A' },
    { value: 'precio:desc', label: 'Precio mayor → menor' },
    { value: 'precio:asc', label: 'Precio menor → mayor' },
    { value: 'created_at:desc', label: 'Más recientes' },
    { value: 'created_at:asc', label: 'Más antiguos' },
  ];

  const handleSortChange = (value: string) => {
    const [field, direction] = value.split(':');

    if (!field || !direction) {
      return;
    }

    router.get(
      ProductController.index.url(),
      { sort: field, direction },
      { preserveState: true, preserveScroll: true },
    );
  };

  const handleDelete = (product: Product) => {
    if (
      confirm(`Estas seguro que desea eliminar el producto: ${product.codigo}?`)
    ) {
      form.delete(ProductController.destroy.url(product.id));
    }
  };
</script>

<AppHead title="Productos" />

<div class="flex h-full flex-1 flex-col rounded-xl p-4 pt-0">
  <div class="sticky top-0 bg-background p-4 z-10 space-y-4">
    <Link href={ProductController.create.url()} class="btn btn-primary w-fit">
      Nuevo Producto
    </Link>
    <div class="flex flex-row items-center justify-between gap-4">
      <span class="text-gray-400"
        >Mostrando <span class="font-semibold text-white"
          >{products.from}-{products.to}</span
        >
        de
        <span class="text-white">{products.total}</span></span
      >
      <div class="flex flex-row items-center gap-2">
        <SortSelect
          value={`${sort.field}:${sort.direction}`}
          options={sortOptions}
          onchange={handleSortChange}
        />
        <!-- NOTE: prefetch click necesita el cacheFor sino no funciona -->
        <div class="join">
          <Link
            prefetch="click"
            cacheFor="3m"
            href={products.prev_page_url!}
            class="join-item btn btn-soft">«</Link
          >
          {#each products.links as item (item.label)}
            {#if !item.label.includes('&laquo;') && !item.label.includes('&raquo;')}
              <Link
                prefetch="click"
                cacheFor="3m"
                href={cleanPageUrl(item.url)!}
                class={cn('join-item btn btn-soft', item.active && 'btn-active')}
                >{item.label}</Link
              >
            {/if}
          {/each}
          <Link
            prefetch="click"
            cacheFor="3m"
            href={products.next_page_url!}
            class="join-item btn btn-soft">»</Link
          >
        </div>
      </div>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class={table()}>
      <thead>
        <tr>
          <th>Id</th>
          <th>Codigo</th>
          <th>Descripcion</th>
          <th class="text-right">Precio</th>
          <th class="text-center">U. Medida</th>
          <th class="text-center">Activo</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        {#each products.data as item (item.id)}
          <tr>
            <th>{item.id}</th>
            <td class="font-mono">{item.codigo}</td>
            <td class="truncate max-w-50">{item.descripcion}</td>
            <td class="font-mono text-right">{item.precio}</td>
            <td class="text-center">{item.unidad_medida}</td>
            <td class="text-center">
              {#if item.activo}
                <span class="inline-block bg-green-500 size-3 rounded-full"
                ></span>
              {:else}
                <span class="inline-block bg-red-500 size-3 rounded-full"
                ></span>
              {/if}
            </td>
            <td class="flex flex-row gap-1">
              <Link href={ProductController.edit(item.id)} class="btn btn-info">
                Editar
              </Link>
              <button
                disabled={form.processing}
                class="btn btn-error"
                onclick={() => handleDelete(item)}
              >
                Borrar
              </button>
            </td>
          </tr>
        {/each}
      </tbody>
    </table>
  </div>
</div>
