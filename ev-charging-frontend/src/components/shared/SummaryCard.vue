<template>
  <div
    class="bg-white rounded-xl p-6 shadow-sm border border-gray-100 relative overflow-hidden transition-all duration-300 hover:shadow-md hover:-translate-y-1">

    <!-- Background Decoration Icon (Faded) -->
    <div class="absolute -right-4 -bottom-4 opacity-5 transform rotate-12 pointer-events-none">
      <!-- Dynamic Component for Icon -->
      <component :is="getIcon(iconName)" class="w-24 h-24" :class="iconColorClass" />
    </div>

    <div class="relative z-10 flex items-start justify-between">
      <div class="flex-1 pr-2">
        <p class="text-sm font-medium text-gray-500 uppercase tracking-wider">{{ title }}</p>

        <h3 class="mt-2 font-bold text-gray-900" :class="valueTextClass">
          <span v-if="prefix" class="text-lg text-gray-500 font-medium ml-1">{{ prefix }}</span>
          {{ formattedValue }}
          <span v-if="suffix" class="text-lg text-gray-500 font-medium ml-1">{{ suffix }}</span>
        </h3>
      </div>

      <!-- Icon Bubble -->
      <div class="p-3 rounded-lg" :class="bgColorClass">
        <component :is="getIcon(iconName)" class="w-6 h-6" :class="iconColorClass" />
      </div>
    </div>

    <div v-if="subtitle" class="mt-4 flex items-center text-sm">
      <span :class="subtitleColorClass" class="font-medium">{{ subtitle }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed, h } from 'vue';

const props = defineProps({
  title: String,
  value: [Number, String],
  prefix: String,
  suffix: String,
  subtitle: String,
  subtitleColor: { type: String, default: 'text-gray-400' },
  iconName: { type: String, required: true },
  color: { type: String, default: 'blue' }
});

// --- Internal Icon Definitions (SVG as Functional Components) ---
const Icons = {
  banknotes: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z" })
    ])
  },
  userGroup: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" })
    ])
  },
  trendingUp: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941" })
    ])
  },
  clock: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" })
    ])
  },


  ticket: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v9.632c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V6.375c0-.621-.504-1.125-1.125-1.125H3.375Z" })
    ])
  },


  bolt: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" })
    ])
  },

  checkBadge: {
    render: () => h('svg', { xmlns: "http://www.w3.org/2000/svg", fill: "none", viewBox: "0 0 24 24", "stroke-width": "1.5", stroke: "currentColor" }, [
      h('path', { "stroke-linecap": "round", "stroke-linejoin": "round", d: "M9 12.75L11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 01-1.043 3.296 3.745 3.745 0 01-3.296 1.043A3.745 3.745 0 0112 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 01-3.296-1.043 3.745 3.745 0 01-1.043-3.296A3.745 3.745 0 013 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 011.043-3.296 3.746 3.746 0 013.296-1.043A3.746 3.746 0 0112 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 013.296 1.043 3.746 3.746 0 011.043 3.296A3.745 3.745 0 0121 12z" })
    ])
  }
};


const valueTextClass = computed(() => {
  const str = String(props.value || '');


  if (str.length > 20) {
    return 'text-lg leading-tight'; 
  }
  if (str.length > 12) {
    return 'text-xl leading-tight';
  }

  // Default for numbers or short text
  return 'text-3xl'; // ~30px
});

const getIcon = (name) => {
  return Icons[name] || Icons.clock; // Default to clock if not found
};

const formattedValue = computed(() => {
  if (typeof props.value === 'number') return props.value.toLocaleString();
  return props.value;
});

const bgColorClass = computed(() => {
  const map = { blue: 'bg-blue-50', green: 'bg-green-50', red: 'bg-red-50', orange: 'bg-orange-50', purple: 'bg-purple-50', gold: 'bg-yellow-50' };
  return map[props.color] || 'bg-gray-50';
});

const iconColorClass = computed(() => {
  const map = { blue: 'text-blue-600', green: 'text-green-600', red: 'text-red-600', orange: 'text-orange-600', purple: 'text-purple-600', gold: 'text-yellow-600' };
  return map[props.color] || 'text-gray-600';
});

const subtitleColorClass = computed(() => props.subtitleColor);
</script>