import { defineComponent, h, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import ApexCharts from 'apexcharts/dist/apexcharts.esm.js'

const ApexChartComponent = defineComponent({
  name: 'ApexChart',
  props: {
    type: { type: String, default: 'line' },
    width: { type: [String, Number], default: '100%' },
    height: { type: [String, Number], default: 350 },
    options: { type: Object, default: () => ({}) },
    series: { type: Array, default: () => [] }
  },
  setup(props) {
    const el = ref<HTMLElement | null>(null)
    let chart: any = null

    const renderChart = async () => {
      if (!el.value) return
      if (chart) {
        await chart.destroy()
      }
      chart = new ApexCharts(el.value, {
        ...props.options,
        chart: {
          ...(props.options as any)?.chart,
          type: props.type as any
        },
        series: props.series as any
      })
      await chart.render()
    }

    onMounted(async () => {
      await renderChart()
    })

    watch(
      () => [props.options, props.series, props.type, props.width, props.height],
      async () => {
        if (!chart) {
          await renderChart()
          return
        }
        await chart.updateOptions(
          {
            ...props.options,
            chart: {
              ...(props.options as any)?.chart,
              type: props.type as any
            }
          } as any,
          false,
          true
        )
        await chart.updateSeries(props.series as any, true)
      },
      { deep: true }
    )

    onBeforeUnmount(async () => {
      if (chart) {
        await chart.destroy()
        chart = null
      }
    })

    return () =>
      h('div', {
        ref: el,
        style: {
          width: typeof props.width === 'number' ? `${props.width}px` : props.width,
          height: typeof props.height === 'number' ? `${props.height}px` : props.height
        }
      })
  }
})

export default defineNuxtPlugin((nuxtApp) => {
  nuxtApp.vueApp.component('apexchart', ApexChartComponent)
})
