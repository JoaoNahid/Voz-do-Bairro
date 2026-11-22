<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Button } from '@/components/ui/button';
import { useToast } from '@/components/ui/toast';
import { useSessionStore } from '@/stores/sessionStore';
import ReportCard, { type ReportItem } from '@/Components/Reports/ReportCard.vue';
import ReportFilters, { type Filters } from '@/Components/Reports/ReportFilters.vue';
import CreateReportDialog from '@/Pages/Reports/CreateReportDialog.vue';
import ShowReportDialog from '@/Pages/Reports/Show.vue';
import {
  PlusCircle,
  Megaphone,
  Inbox,
  Loader2,
  ChevronLeft,
  ChevronRight,
} from 'lucide-vue-next';

const emit = defineEmits<{
  (e: 'require-auth', tab: 'login' | 'register'): void;
}>();

const sessionStore = useSessionStore();
const { toast } = useToast();

const reports = ref<ReportItem[]>([]);
const availableNeighborhoods = ref<string[]>([]);
const isLoading = ref(false);

const pagination = ref({
  current_page: 1,
  last_page: 1,
  total: 0,
  per_page: 15,
});

const filters = ref<Filters>({
  search: '',
  neighborhood: '',
  category: '',
  status: 'aberto',
  sort: 'latest',
});

// Dialogs state
const isCreateDialogOpen = ref(false);
const isShowDialogOpen = ref(false);
const selectedReport = ref<ReportItem | null>(null);

async function fetchNeighborhoods() {
  try {
    const res = await fetch('/api/reports/neighborhoods');
    if (res.ok) {
      const data = await res.json();
      availableNeighborhoods.value = data.data || [];
    }
  } catch (err) {
    console.error('Falha ao carregar lista de bairros:', err);
  }
}

async function fetchReports(page = 1) {
  isLoading.value = true;
  try {
    const params = new URLSearchParams();
    params.set('page', String(page));
    params.set('per_page', '12');

    if (filters.value.search) params.set('search', filters.value.search);
    if (filters.value.neighborhood) params.set('neighborhood', filters.value.neighborhood);
    if (filters.value.category) params.set('category', filters.value.category);
    if (filters.value.status) params.set('status', filters.value.status);
    if (filters.value.sort && filters.value.sort !== 'latest') {
      params.set('sort', filters.value.sort);
    }

    const res = await fetch(`/api/reports?${params.toString()}`);
    if (res.ok) {
      const data = await res.json();
      reports.value = data.data || [];
      pagination.value = {
        current_page: data.current_page || 1,
        last_page: data.last_page || 1,
        total: data.total || 0,
        per_page: data.per_page || 12,
      };
    }
  } catch (err) {
    toast({
      title: 'Erro ao carregar relatos',
      description: 'Não foi possível carregar a listagem de demandas.',
      variant: 'destructive',
    });
  } finally {
    isLoading.value = false;
  }
}

function handleOpenCreate() {
  if (!sessionStore.isAuthenticated) {
    toast({
      title: 'Login Necessário',
      description: 'Cadastre-se ou entre em sua conta para registrar uma nova demanda comunitária.',
      variant: 'default',
    });
    emit('require-auth', 'login');
    return;
  }
  isCreateDialogOpen.value = true;
}

function handleViewDetails(report: ReportItem) {
  selectedReport.value = report;
  isShowDialogOpen.value = true;
}

function handleCreated() {
  fetchReports(1);
  fetchNeighborhoods();
}

function handleResetFilters() {
  filters.value = {
    search: '',
    neighborhood: '',
    category: '',
    status: 'aberto',
    sort: 'latest',
  };
  fetchReports(1);
}

function handleReportVoted(payload: any) {
  const target = reports.value.find((r) => r.id === payload.reportId);
  if (target) {
    target.upvotes_count = payload.upvotesCount;
    target.downvotes_count = payload.downvotesCount;
    target.score = payload.score;
    target.votes_count = payload.upvotesCount;
    target.user_vote = payload.userVote;
  }
  if (selectedReport.value && selectedReport.value.id === payload.reportId) {
    selectedReport.value.upvotes_count = payload.upvotesCount;
    selectedReport.value.downvotes_count = payload.downvotesCount;
    selectedReport.value.score = payload.score;
    selectedReport.value.votes_count = payload.upvotesCount;
    selectedReport.value.user_vote = payload.userVote;
  }
}

onMounted(() => {
  fetchNeighborhoods();
  fetchReports(1);
});
</script>

<template>
  <div class="py-8 sm:py-12 bg-slate-50 min-h-screen">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-7xl space-y-8">
      <!-- Header Banner -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-6 sm:p-8 rounded-2xl border border-slate-200/80 shadow-sm">
        <div class="space-y-2">
          <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">
            <Megaphone class="w-3.5 h-3.5" />
            <span>Transparência Pública e Participação Cidadã</span>
          </div>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
            Demandas Comunitárias dos Bairros
          </h1>
          <p class="text-sm sm:text-base text-slate-600 max-w-2xl">
            Acompanhe em tempo real os problemas urbanos apontados pelos moradores de Pouso Alegre. Navegue livremente por bairro, categoria ODS ou registre sua demanda.
          </p>
        </div>

        <Button
          size="lg"
          @click="handleOpenCreate"
          class="bg-primary hover:bg-primary/90 text-white font-semibold shadow-sm shrink-0 self-start md:self-center"
        >
          <PlusCircle class="w-4 h-4 mr-2" />
          Registrar Demanda
        </Button>
      </div>

      <!-- Filters Section -->
      <ReportFilters
        v-model="filters"
        :available-neighborhoods="availableNeighborhoods"
        :is-loading="isLoading"
        @filter="fetchReports(1)"
        @reset="handleResetFilters"
      />

      <!-- Content Section -->
      <div v-if="isLoading" class="py-20 flex flex-col items-center justify-center text-slate-400 gap-3">
        <Loader2 class="w-8 h-8 animate-spin text-primary" />
        <span class="text-xs sm:text-sm">Carregando demandas comunitárias...</span>
      </div>

      <div v-else-if="reports.length === 0" class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-xl mx-auto space-y-4">
        <div class="w-14 h-14 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
          <Inbox class="w-7 h-7" />
        </div>
        <div class="space-y-1">
          <h3 class="text-lg font-bold text-slate-900">Nenhum relato encontrado</h3>
          <p class="text-xs sm:text-sm text-slate-500">
            Não encontramos ocorrências para os filtros selecionados ou este bairro ainda não possui relatos registrados.
          </p>
        </div>
        <Button
          variant="outline"
          @click="handleOpenCreate"
          class="border-primary/30 text-primary hover:bg-primary/5"
        >
          <PlusCircle class="w-4 h-4 mr-1.5" />
          Seja o primeiro a relatar
        </Button>
      </div>

      <div v-else class="space-y-6">
        <!-- Results Count -->
        <div class="flex items-center justify-between text-xs sm:text-sm text-slate-500 px-1">
          <span>Mostrando <strong>{{ reports.length }}</strong> de <strong>{{ pagination.total }}</strong> demandas</span>
          <span v-if="filters.neighborhood" class="font-medium text-slate-700">Bairro: {{ filters.neighborhood }}</span>
        </div>

        <!-- Reports Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
          <ReportCard
            v-for="rep in reports"
            :key="rep.id"
            :report="rep"
            :current-user-id="sessionStore.user?.id"
            @view-details="handleViewDetails"
            @voted="handleReportVoted"
            @require-auth="emit('require-auth', 'login')"
          />
        </div>

        <!-- Pagination Controls -->
        <div v-if="pagination.last_page > 1" class="flex items-center justify-center gap-2 pt-4">
          <Button
            variant="outline"
            size="sm"
            :disabled="pagination.current_page <= 1"
            @click="fetchReports(pagination.current_page - 1)"
          >
            <ChevronLeft class="w-4 h-4 mr-1" />
            Anterior
          </Button>
          <span class="text-xs text-slate-600 px-3">
            Página {{ pagination.current_page }} de {{ pagination.last_page }}
          </span>
          <Button
            variant="outline"
            size="sm"
            :disabled="pagination.current_page >= pagination.last_page"
            @click="fetchReports(pagination.current_page + 1)"
          >
            Próxima
            <ChevronRight class="w-4 h-4 ml-1" />
          </Button>
        </div>
      </div>
    </div>

    <!-- Modals -->
    <CreateReportDialog
      :open="isCreateDialogOpen"
      @update:open="isCreateDialogOpen = $event"
      @created="handleCreated"
      @require-auth="emit('require-auth', $event)"
    />

    <ShowReportDialog
      :open="isShowDialogOpen"
      :report="selectedReport"
      :current-user-id="sessionStore.user?.id"
      @update:open="isShowDialogOpen = $event"
      @voted="handleReportVoted"
      @require-auth="emit('require-auth', 'login')"
    />
  </div>
</template>
