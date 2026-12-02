<script lang="ts">
  import type { SortOption } from '@/types/ui';

  type Props = {
    value: string;
    options: SortOption[];
    onchange: (value: string) => void;
  };

  let { value, options, onchange }: Props = $props();
</script>

<select
  class="select select-sm"
  {value}
  onchange={(event) => onchange(event.currentTarget.value)}
>
  {#each options as option (option.value)}
    <option value={option.value}>{option.label}</option>
  {/each}
</select>
