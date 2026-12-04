import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { IonicModule, ToastController, AlertController, ModalController, ActionSheetController } from '@ionic/angular';
import { AuthService } from '../services/auth';
import { Router } from '@angular/router';
import { validarCedulaEcuador, validarTelefono } from '../services/validation';
import { AutoguardadoBorradorService } from '../services/autoguardado_borrador.service';

@Component({
  selector: 'app-gestion-pacientes',
  templateUrl: './gestion-pacientes.page.html',
  styleUrls: ['./gestion-pacientes.page.scss'],
  standalone: true,
  imports: [CommonModule, FormsModule, IonicModule]
})
export class GestionPacientesPage implements OnInit {
  // Objeto de control de errores de campos para animación de parpadeo rojo
  erroresCampos: { [key: string]: boolean } = {};
  pacientes: any[] = [];
  // Lista de pacientes filtrados por la búsqueda
  pacientesFiltrados: any[] = [];
  // Lista de pacientes visibles en el DOM (Paginación / Renderizado progresivo)
  pacientesVisibles: any[] = [];
  tamanoPagina: number = 20;
  paginaActual: number = 1;
  catalogosCargados: boolean = false;

  // Texto ingresado en el buscador
  filtroBusqueda: string = '';
  // Filtro de edad (todos, infantes, jovenes, adultos)
  filtroGrupoEdad: string = 'todos';
  // Indicador de carga
  isLoading: boolean = false;
  // Bandera para abrir/cerrar el modal del formulario
  mostrarModal: boolean = false;

  // Control de visualización interactiva de campos
  mostrarConfigVisualizacion: boolean = false;
  configCampos = {
    mostrarNacimiento: true,
    mostrarTelefono: true,
    mostrarCorreo: false,
    mostrarDireccion: true,
    mostrarUbicacion: false, // Parroquia y Barrio
    mostrarTrabajo: false, // Empresa y Cargo
    mostrarSexo: true,
    mostrarTipoSangre: true
  };

  // Objeto que representa al paciente en edición o creación con valores por defecto
  pacienteForm = {
    id_paciente: null as number | null,
    tipo_documento: 'cedula',
    cedula: '',
    cedula_incorrecta: false,
    nombres: '',
    apellidos: '',
    fecha_nacimiento: '',
    telefono: '0000000000',
    telefono_domicilio: '',
    email: 'NoTiene@NoTiene.com',
    direccion: '',
    parroquia: '',
    barrio_sector: '',
    empresa: 'No Tiene',
    puesto_cargo: 'No Tiene',
    foto: '',
    eliminar_foto: false,
    consentimiento_datos: 0,
    sexo: '',
    tipo_sangre: 'No Sabe',
    alergia: 'No Sabe'
  };

  listaParroquias: string[] = ['MALCHINGUÍ', 'TABACUNDO', 'TOCACHI', 'LA ESPERANZA', 'TUPIGACHI'];
  listaBarrios: string[] = [
    '24 DE MAYO', 
    'GARCIA MORENO', 
    'IMBABURA', 
    'LA BUENA ESPERANZA', 
    'LA CONCEPCION', 
    'PEDRO MONCAYO', 
    'PICHINCHA', 
    'QUITO NORTE', 
    'QUITO SUR', 
    'SAN CARLOS', 
    'SAN JUAN, STA EULALIA, OYACACHI', 
    'BEATERIO, SANTA MARIANITA', 
    'EL ROSARIO MALCHINGUI', 
    'MERCED, VENENCIA, HOSPITAL'
  ];

  tituloFormulario: string = 'Nuevo Paciente';
  cedulaDuplicada: boolean = false;
  cedulaOriginal: string = '';
  isUploadingFoto: boolean = false;

  // Rol del usuario activo en el sistema
  currentUserRol: number | null = null;

  // Determina si el rol activo es Médico (2) o TIC (1) para campos no obligatorios
  get esMedicoOTic(): boolean {
    return this.currentUserRol === 1 || this.currentUserRol === 2;
  }

  // Determina si el rol activo es Personal TIC (1) facultado para administrar catálogos
  get esPersonalTic(): boolean {
    return this.currentUserRol === 1 || this.authService.isAdmin();
  }

  // Control para ingreso manual de nueva parroquia o barrio
  mostrarInputOtraParroquia: boolean = false;
  otraParroquiaManual: string = '';
  mostrarInputOtroBarrio: boolean = false;
  otroBarrioManual: string = '';

  // Control de búsqueda interactiva en tiempo real para Parroquia
  busquedaParroquia: string = '';
  mostrarDropdownParroquia: boolean = false;
  private timerCerrarParroquia: any = null;

  // Control de búsqueda interactiva en tiempo real para Barrio
  busquedaBarrio: string = '';
  mostrarDropdownBarrio: boolean = false;
  private timerCerrarBarrio: any = null;

  /**
   * DOCUMENTACIÓN: Normaliza una cadena eliminando diacríticos/tildes y convirtiéndola a minúsculas
   * para búsquedas predictivas rápidas e insensibles a formato.
   */
  normalizarFiltro(texto: string): string {
    if (!texto) return '';
    return texto
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .toLowerCase()
      .trim();
  }

  get listaParroquiasFiltradas(): string[] {
    return this.listaParroquias.filter(p => p && p.trim() !== 'OTRO' && p.trim() !== '__AGREGAR_NUEVA__');
  }

  get listaBarriosFiltrados(): string[] {
    return this.listaBarrios.filter(b => b && b.trim() !== 'OTRO' && b.trim() !== '__AGREGAR_NUEVO__');
  }

  get parroquiasSugeridas(): string[] {
    const lista = this.listaParroquiasFiltradas;
    if (!this.busquedaParroquia || !this.busquedaParroquia.trim()) {
      return lista;
    }
    const query = this.normalizarFiltro(this.busquedaParroquia);
    return lista.filter(p => this.normalizarFiltro(p).includes(query));
  }

  get barriosSugeridos(): string[] {
    const lista = this.listaBarriosFiltrados;
    if (!this.busquedaBarrio || !this.busquedaBarrio.trim()) {
      return lista;
    }
    const query = this.normalizarFiltro(this.busquedaBarrio);
    return lista.filter(b => this.normalizarFiltro(b).includes(query));
  }

  async presentFotoSourceActionSheet(galleryInput: HTMLInputElement, cameraInput: HTMLInputElement) {
    const actionSheet = await this.actionSheetCtrl.create({
      header: 'Seleccionar Origen de la Foto',
      buttons: [
        {
          text: 'Tomar foto (Cámara)',
          icon: 'camera-outline',
          handler: () => { cameraInput.click(); }
        },
        {
          text: 'Seleccionar de la galería',
          icon: 'images-outline',
          handler: () => { galleryInput.click(); }
        },
        {
          text: 'Cancelar',
          icon: 'close-outline',
          role: 'cancel'
        }
      ]
    });
    await actionSheet.present();
  }

  /**
   * DOCUMENTACIÓN: Maneja la selección de la foto del rostro, comprime en cliente con canvas HTML5
   * y sube a Google Drive con respaldo local inmediato en Base64 para máxima disponibilidad.
   */
  async onFotoChange(event: any) {
    const file = event.target.files && event.target.files[0];
    if (!file) return;

    this.isUploadingFoto = true;
    this.pacienteForm.eliminar_foto = false;
    try {
      // 1. Comprimir en cliente con canvas HTML5 (máx 800px) para optimizar envío (~60-120KB)
      const dataUrl = await this.comprimirImagen(file, 800, 0.82);
      if (!dataUrl) {
        this.isUploadingFoto = false;
        this.presentToast('No se pudo procesar la foto seleccionada.', 'warning');
        return;
      }

      // 2. Previsualización y fallback local inmediato
      this.pacienteForm.foto = dataUrl;

      // 3. Subida a Google Drive mediante Google Apps Script
      const base64String = dataUrl.split(',')[1];
      const safeCedula = this.pacienteForm.cedula ? this.pacienteForm.cedula.trim() : 'nuevo';
      const fileName = `paciente_${safeCedula}_${Date.now()}.jpg`;

      this.authService.uploadImageToDrive(base64String, fileName, 'image/jpeg').subscribe({
        next: (res: any) => {
          this.isUploadingFoto = false;
          if (res && res.status === 'success' && res.fileUrl) {
            this.pacienteForm.foto = this.convertirUrlDriveDirecto(res.fileUrl);
            this.presentToast('Foto de rostro subida exitosamente a Google Drive.', 'success');
          } else {
            // Se mantiene el dataUrl local como respaldo seguro
            this.presentToast('Foto de rostro capturada y lista para guardar.', 'success');
          }
        },
        error: (err: any) => {
          this.isUploadingFoto = false;
          console.warn('Google Drive no disponible en este momento, usando respaldo local:', err);
          // Mantiene el dataUrl para que el usuario no quede bloqueado
          this.presentToast('Foto capturada localmente y lista para guardar.', 'success');
        }
      });
    } catch (e) {
      this.isUploadingFoto = false;
      console.error('Error al procesar la foto:', e);
      this.presentToast('Error al capturar la foto.', 'danger');
    }
  }

  /**
   * DOCUMENTACIÓN: Remueve la foto asignada al paciente.
   */
  eliminarFoto() {
    this.pacienteForm.foto = '';
    this.pacienteForm.eliminar_foto = true;
    this.presentToast('Foto removida. Guarde para aplicar los cambios.', 'medium');
  }

  /**
   * DOCUMENTACIÓN: Comprime una imagen en canvas HTML5 para optimizar carga y peso (~60-120 KB).
   */
  comprimirImagen(file: File, maxDim: number = 800, calidad: number = 0.82): Promise<string> {
    return new Promise((resolve) => {
      const reader = new FileReader();
      reader.onload = (e: any) => {
        const img = new Image();
        img.onload = () => {
          let w = img.width, h = img.height;
          if (w > maxDim || h > maxDim) {
            if (w > h) { h = Math.round((h * maxDim) / w); w = maxDim; }
            else { w = Math.round((w * maxDim) / h); h = maxDim; }
          }
          const canvas = document.createElement('canvas');
          canvas.width = w; canvas.height = h;
          const ctx = canvas.getContext('2d');
          if (!ctx) {
            resolve(e.target.result as string);
            return;
          }
          ctx.drawImage(img, 0, 0, w, h);
          resolve(canvas.toDataURL('image/jpeg', calidad));
        };
        img.onerror = () => resolve(e.target.result as string);
        img.src = e.target.result;
      };
      reader.onerror = () => resolve('');
      reader.readAsDataURL(file);
    });
  }

  // Banderas de permisos por rol
  puedeCrear: boolean = true;
  puedeModificar: boolean = true;
  puedeEliminar: boolean = true;

  // Estado del servicio de autoguardado y restauración de borrador
  borradorRestauradoInfo: { hora: string } | null = null;
  ultimoGuardadoBorrador: string = '';

  constructor(
    private authService: AuthService,
    private toastController: ToastController,
    private alertController: AlertController,
    private router: Router,
    private actionSheetCtrl: ActionSheetController,
    private autoguardadoService: AutoguardadoBorradorService
  ) {}

  ngOnInit() {
    this.cargarConfigCampos();
    this.cargarPacientes();
    this.validarPermisos();
    this.verificarAperturaNuevoPaciente();
  }

  ionViewWillEnter() {
    this.validarPermisos();
    this.verificarAperturaNuevoPaciente();
  }

  /**
   * DOCUMENTACIÓN: Verifica si se solicitó la apertura automática del formulario de nuevo paciente
   * (por ejemplo desde Atención Médica / Expediente) y precarga la búsqueda si existe.
   */
  verificarAperturaNuevoPaciente() {
    try {
      const abrir = sessionStorage.getItem('abrir_nuevo_paciente');
      const busqueda = sessionStorage.getItem('paciente_busqueda_previa') || '';
      if (abrir === 'true') {
        sessionStorage.removeItem('abrir_nuevo_paciente');
        sessionStorage.removeItem('paciente_busqueda_previa');
        this.abrirNuevoPaciente();
        if (busqueda) {
          const limpia = busqueda.trim();
          if (/^\d+$/.test(limpia)) {
            this.pacienteForm.cedula = limpia;
          } else {
            this.pacienteForm.apellidos = limpia;
          }
        }
      }
    } catch (e) {
      console.error('Error al verificar nuevo paciente:', e);
    }
  }

  /**
   * DOCUMENTACIÓN: Transforma cualquier URL de Google Drive a formato miniatura directo de 800px
   * para reducir drásticamente el peso de descarga y evitar bloqueos 403.
   */
  convertirUrlDriveDirecto(url: string): string {
    if (!url || typeof url !== 'string') return '';
    if (url.includes('PacientesBD_Images') || url.startsWith('C:') || url.startsWith('D:')) {
      return '';
    }
    if (!url.includes('drive.google.com') && !url.includes('googleusercontent.com')) {
      return url;
    }
    let fileId = '';
    if (url.includes('googleusercontent.com/d/')) {
      fileId = url.split('/d/')[1]?.split(/[?&#]/)[0] || '';
    } else if (url.includes('drive.google.com')) {
      const match = url.match(/\/d\/([a-zA-Z0-9_-]+)/) || url.match(/[?&]id=([a-zA-Z0-9_-]+)/);
      if (match && match[1]) {
        fileId = match[1];
      }
    }
    if (fileId) {
      return `https://drive.google.com/thumbnail?id=${fileId}&sz=w800`;
    }
    return url;
  }

  /**
   * DOCUMENTACIÓN: Carga el catálogo unificado de parroquias y barrios bajo demanda.
   */
  cargarCatalogos() {
    if (this.catalogosCargados) return;
    this.catalogosCargados = true;
    this.authService.getParroquiasYBarrios().subscribe({
      next: (res: any) => {
        if (res.status === 'success') {
          if (res.parroquias && res.parroquias.length > 0) {
            this.listaParroquias = res.parroquias;
          }
          if (res.barrios && res.barrios.length > 0) {
            this.listaBarrios = res.barrios;
          }
        }
      },
      error: (err) => {
        console.error('Error al cargar catálogos de parroquias y barrios:', err);
      }
    });
  }

  toggleConfigVisualizacion() {
    this.mostrarConfigVisualizacion = !this.mostrarConfigVisualizacion;
  }

  cargarConfigCampos() {
    const configGuardada = localStorage.getItem('config_visualizacion_pacientes');
    if (configGuardada) {
      try {
        this.configCampos = JSON.parse(configGuardada);
      } catch (e) {
        console.error('Error al cargar configuración de visualización:', e);
      }
    }
  }

  guardarConfigCampos() {
    localStorage.setItem('config_visualizacion_pacientes', JSON.stringify(this.configCampos));
  }

  /**
   * DOCUMENTACIÓN: Valida los permisos según el rol activo.
   */
  validarPermisos() {
    const session = this.authService.getSession();
    if (session && session.id_rol) {
      const rol = Number(session.id_rol);
      this.currentUserRol = rol;
      if (rol === 1) { // Sistema / TIC
        this.puedeCrear = true;
        this.puedeModificar = true;
        this.puedeEliminar = true;
      } else if (rol === 2 || rol === 4) { // Medico o Enfermería
        this.puedeCrear = true;
        this.puedeModificar = true;
        this.puedeEliminar = false;
      } else if (rol === 3) { // Administrativo
        this.puedeCrear = false;
        this.puedeModificar = false;
        this.puedeEliminar = false;
      }
    }
  }

  errorCarga: boolean = false;

  /**
   * DOCUMENTACIÓN: Carga la lista detallada de pacientes desde el backend de forma optimizada.
   * @param forzar Si es true, ignora la caché y solicita datos frescos al servidor.
   */
  cargarPacientes(forzar: boolean = false) {
    this.isLoading = true;
    this.errorCarga = false;
    this.authService.getPacientesDetalle(forzar).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.status === 'success') {
          this.errorCarga = false;
          // Optimizar imágenes y guardar en memoria unificando foto y foto_rostro
          this.pacientes = (res.data || []).map((p: any) => {
            const rawFoto = p.foto || p.foto_rostro || '';
            p.foto = rawFoto ? this.convertirUrlDriveDirecto(rawFoto) : null;
            return p;
          });
          this.filtrarPacientes();
        } else {
          this.errorCarga = true;
          this.presentToast(res.message || 'Error al cargar pacientes.', 'danger');
        }
      },
      error: (err) => {
        this.isLoading = false;
        this.errorCarga = true;
        console.error('Error al cargar pacientes:', err);
        // Si el usuario presiona reintentar y estamos en producción, forzar recarga para re-validar reto anti-bot
        if (forzar && typeof window !== 'undefined' && window.location.hostname.includes('infinityfree')) {
          window.location.reload();
          return;
        }
        this.presentToast('Error de conexión con el servidor. Presione "Reintentar".', 'danger');
      }
    });
  }

  /**
   * Calcula la edad en años del paciente a partir de su fecha de nacimiento
   */
  calcularEdadAnios(fechaNacimiento: string): number {
    if (!fechaNacimiento) return 99; // Adulto por defecto si no hay fecha
    const fn = new Date(fechaNacimiento);
    const hoy = new Date();
    let edad = hoy.getFullYear() - fn.getFullYear();
    const m = hoy.getMonth() - fn.getMonth();
    if (m < 0 || (m === 0 && hoy.getDate() < fn.getDate())) {
      edad--;
    }
    return edad;
  }

  /**
   * DOCUMENTACIÓN: Filtra los pacientes en tiempo real y asigna el primer bloque paginado.
   */
  filtrarPacientes() {
    const query = this.filtroBusqueda.toLowerCase().trim();
    let filtrados = [...this.pacientes];

    // 1. Filtrar por grupo de edad
    if (this.filtroGrupoEdad !== 'todos') {
      filtrados = filtrados.filter(p => {
        const edad = this.calcularEdadAnios(p.fecha_nacimiento);
        if (this.filtroGrupoEdad === 'infantes') {
          return edad < 5;
        } else if (this.filtroGrupoEdad === 'jovenes') {
          return edad >= 5 && edad < 18;
        } else if (this.filtroGrupoEdad === 'adultos') {
          return edad >= 18;
        }
        return true;
      });
    }

    // 2. Filtrar por texto de búsqueda
    if (query) {
      filtrados = filtrados.filter(p => 
        (p.nombres && p.nombres.toLowerCase().includes(query)) ||
        (p.apellidos && p.apellidos.toLowerCase().includes(query)) ||
        (p.cedula && p.cedula.includes(query))
      );
    }

    this.pacientesFiltrados = filtrados;
    this.paginaActual = 1;
    this.pacientesVisibles = this.pacientesFiltrados.slice(0, this.tamanoPagina * this.paginaActual);
  }

  /**
   * Carga el siguiente bloque de pacientes al hacer scroll hacia abajo (Progressive Loading).
   */
  cargarMasPacientes(event: any) {
    setTimeout(() => {
      this.paginaActual++;
      this.pacientesVisibles = this.pacientesFiltrados.slice(0, this.tamanoPagina * this.paginaActual);
      event.target.complete();
      if (this.pacientesVisibles.length >= this.pacientesFiltrados.length) {
        event.target.disabled = true;
      }
    }, 100);
  }

  /**
   * trackBy para que Angular reutilice nodos DOM y no recree la lista completa en cada cambio.
   */
  trackByPaciente(index: number, item: any): any {
    return item.id_paciente || item.cedula || index;
  }

  /**
   * DOCUMENTACIÓN: Limita el calendario para evitar seleccionar fechas de nacimiento futuras.
   */
  getMaxDate(): string {
    return new Date().toISOString().split('T')[0];
  }

  isValidCedula(cedula: string): boolean {
    return validarCedulaEcuador(cedula);
  }

  // Verifica con el backend si la cédula o pasaporte ingresado ya existe registrado
  checkCedulaDuplicada() {
    this.cedulaDuplicada = false;
    const cleanCedula = this.pacienteForm.cedula ? this.pacienteForm.cedula.trim() : '';
    if (cleanCedula === this.cedulaOriginal) {
      return;
    }
    const shouldCheck = this.pacienteForm.tipo_documento === 'cedula'
      ? (cleanCedula.length === 10 && this.isValidCedula(cleanCedula))
      : (cleanCedula.length >= 5);

    if (shouldCheck) {
      this.authService.getPacienteData(cleanCedula).subscribe({
        next: (res: any) => {
          if (res.status === 'success') {
            this.cedulaDuplicada = true;
          }
        },
        error: (err: any) => {
          console.error('Error al verificar cédula/pasaporte:', err);
        }
      });
    }
  }

  onCedulaInput() {
    this.checkCedulaDuplicada();
    if (this.pacienteForm.tipo_documento === 'cedula' && this.pacienteForm.cedula && this.pacienteForm.cedula.length === 10 && this.isValidCedula(this.pacienteForm.cedula)) {
      if (this.pacienteForm.cedula_incorrecta) {
        this.pacienteForm.cedula_incorrecta = false;
        this.presentToast('¡Cédula válida ingresada! Se actualizó de provisional a oficial.', 'success');
      }
    }
  }

  /**
   * DOCUMENTACIÓN: Abre el formulario en blanco para crear un nuevo paciente con valores por defecto.
   */
  abrirNuevoPaciente() {
    this.tituloFormulario = 'Nuevo Paciente';
    this.cedulaOriginal = '';
    this.cedulaDuplicada = false;
    this.erroresCampos = {};
    this.mostrarInputOtraParroquia = false;
    this.otraParroquiaManual = '';
    this.mostrarInputOtroBarrio = false;
    this.otroBarrioManual = '';
    this.busquedaParroquia = '';
    this.mostrarDropdownParroquia = false;
    this.busquedaBarrio = '';
    this.mostrarDropdownBarrio = false;
    this.pacienteForm = {
      id_paciente: null,
      tipo_documento: 'cedula',
      cedula: '',
      cedula_incorrecta: false,
      nombres: '',
      apellidos: '',
      fecha_nacimiento: '',
      telefono: '0000000000',
      telefono_domicilio: '',
      email: this.esMedicoOTic ? '' : 'NoTiene@NoTiene.com',
      direccion: '',
      parroquia: '',
      barrio_sector: '',
      empresa: this.esMedicoOTic ? '' : 'No Tiene',
      puesto_cargo: this.esMedicoOTic ? '' : 'No Tiene',
      foto: '',
      eliminar_foto: false,
      consentimiento_datos: 0,
      sexo: '',
      tipo_sangre: 'No Sabe',
      alergia: 'No Sabe'
    };
    if (!this.catalogosCargados) {
      this.cargarCatalogos();
      this.actualizarListasDesdePacientes();
    }
    // Verificar si existe borrador automático previo
    this.verificarYRestaurarBorradorPaciente();
    this.mostrarModal = true;
  }

  /**
   * DOCUMENTACIÓN: Verifica y restaura el borrador de nuevo paciente si existe en localStorage.
   */
  verificarYRestaurarBorradorPaciente() {
    const borrador = this.autoguardadoService.obtenerBorrador('paciente', 'nuevo');
    if (borrador && borrador.datos) {
      this.pacienteForm = {
        ...this.pacienteForm,
        ...borrador.datos
      };
      if (this.pacienteForm.parroquia) this.busquedaParroquia = this.pacienteForm.parroquia;
      if (this.pacienteForm.barrio_sector) this.busquedaBarrio = this.pacienteForm.barrio_sector;
      this.borradorRestauradoInfo = { hora: borrador.hora_legible };
      this.ultimoGuardadoBorrador = borrador.hora_legible;
    } else {
      this.borradorRestauradoInfo = null;
      this.ultimoGuardadoBorrador = '';
    }
  }

  /**
   * DOCUMENTACIÓN: Dispara autoguardado debounced cuando el usuario escribe en el formulario de paciente.
   */
  onCampoPacienteModificado() {
    if (this.pacienteForm.id_paciente) return; // No guardar borrador en modo edición
    this.autoguardadoService.guardarBorradorDebounced(
      'paciente',
      'nuevo',
      this.pacienteForm,
      {
        cedula: this.pacienteForm.cedula,
        nombres: `${this.pacienteForm.apellidos || ''} ${this.pacienteForm.nombres || ''}`.trim()
      },
      (hora: string) => {
        this.ultimoGuardadoBorrador = hora;
      }
    );
  }

  /**
   * DOCUMENTACIÓN: Descarta el borrador de paciente y reinicia el formulario en blanco.
   */
  descartarBorradorPaciente() {
    this.autoguardadoService.eliminarBorrador('paciente', 'nuevo');
    this.borradorRestauradoInfo = null;
    this.ultimoGuardadoBorrador = '';
    this.abrirNuevoPaciente();
    this.presentToast('Borrador descartado correctamente.', 'medium');
  }

  /**
   * DOCUMENTACIÓN: Abre el formulario con los datos cargados del paciente a editar, aplicando defaults a campos vacíos.
   */
  editarPaciente(paciente: any) {
    this.tituloFormulario = 'Editar Paciente';
    this.cedulaOriginal = paciente.cedula || '';
    this.cedulaDuplicada = false;
    this.erroresCampos = {};
    this.borradorRestauradoInfo = null;
    this.ultimoGuardadoBorrador = '';
    this.mostrarInputOtraParroquia = false;
    this.otraParroquiaManual = '';
    this.mostrarInputOtroBarrio = false;
    this.otroBarrioManual = '';
    this.busquedaParroquia = paciente.parroquia || '';
    this.mostrarDropdownParroquia = false;
    this.busquedaBarrio = paciente.barrio_sector || '';
    this.mostrarDropdownBarrio = false;

    // Detectar tipo de documento
    const esCedulaIncorrecta = (paciente.cedula_incorrecta == 1 || paciente.cedula_incorrecta === true || paciente.cedula_incorrecta === '1');
    const tipo = (esCedulaIncorrecta || (paciente.cedula && paciente.cedula.length === 10 && validarCedulaEcuador(paciente.cedula)) || paciente.tipo_documento === 'cedula')
      ? 'cedula'
      : 'pasaporte';

    let tipoSangreNormalizado = (paciente.tipo_sangre && paciente.tipo_sangre.trim()) ? paciente.tipo_sangre.trim() : 'No Sabe';
    if (tipoSangreNormalizado.toLowerCase() === 'no sabe' || tipoSangreNormalizado.toLowerCase() === 'nosabe' || tipoSangreNormalizado === '') {
      tipoSangreNormalizado = 'No Sabe';
    }

    let alergiaNormalizada = (paciente.alergia && paciente.alergia.trim()) ? paciente.alergia.trim() : 'No Sabe';
    if (alergiaNormalizada === 'DATO FALTANTE' || !alergiaNormalizada) {
      alergiaNormalizada = 'No Sabe';
    }

    // Si la parroquia o barrio no están en las listas dinámicas, incorporarlas
    const parrExistente = (paciente.parroquia || '').trim().toUpperCase();
    if (parrExistente && parrExistente !== 'OTRO' && !this.listaParroquias.includes(parrExistente)) {
      this.listaParroquias.push(parrExistente);
      this.ordenarListas();
    }
    const barExistente = (paciente.barrio_sector || '').trim().toUpperCase();
    if (barExistente && barExistente !== 'OTRO' && !this.listaBarrios.includes(barExistente)) {
      this.listaBarrios.push(barExistente);
      this.ordenarListas();
    }

    // Clonamos para evitar modificar la lista directamente antes de guardar en la base de datos
    const fotoExistente = paciente.foto || paciente.foto_rostro || '';
    this.pacienteForm = { 
      ...paciente,
      foto: this.convertirUrlDriveDirecto(fotoExistente),
      eliminar_foto: false,
      tipo_documento: tipo,
      cedula_incorrecta: esCedulaIncorrecta,
      telefono: paciente.telefono || '0000000000',
      telefono_domicilio: paciente.telefono_domicilio || '',
      parroquia: paciente.parroquia || '',
      barrio_sector: paciente.barrio_sector || '',
      sexo: paciente.sexo || '',
      tipo_sangre: tipoSangreNormalizado,
      alergia: alergiaNormalizada,
      email: (paciente.email && paciente.email.trim() && paciente.email.trim() !== 'NoTiene@NoTiene.com') ? paciente.email.trim() : (this.esMedicoOTic ? '' : 'NoTiene@NoTiene.com'),
      empresa: (paciente.empresa && paciente.empresa.trim() && paciente.empresa.trim() !== 'No Tiene') ? paciente.empresa.trim() : (this.esMedicoOTic ? '' : 'No Tiene'),
      puesto_cargo: (paciente.puesto_cargo && paciente.puesto_cargo.trim() && paciente.puesto_cargo.trim() !== 'No Tiene') ? paciente.puesto_cargo.trim() : (this.esMedicoOTic ? '' : 'No Tiene')
    };
    if (!this.catalogosCargados) {
      this.cargarCatalogos();
      this.actualizarListasDesdePacientes();
    }
    this.mostrarModal = true;
  }

  /**
   * DOCUMENTACIÓN: Cierra el modal de formulario.
   */
  cerrarModal() {
    this.mostrarModal = false;
  }

  /**
   * DOCUMENTACIÓN: Guarda el paciente (creando o actualizando según corresponda) y valida todos los campos obligatorios.
   */
  guardarPaciente() {
    this.erroresCampos = {};
    let faltanCampos = false;
    let mensajeError = '';

    // Validar tipo_documento
    if (!this.pacienteForm.tipo_documento) {
      this.erroresCampos['tipo_documento'] = true;
      mensajeError = 'Debe seleccionar el tipo de documento.';
      faltanCampos = true;
    }

    // Validar identificación
    if (!this.pacienteForm.cedula || !this.pacienteForm.cedula.trim()) {
      this.erroresCampos['cedula'] = true;
      if (!mensajeError) mensajeError = 'Debe ingresar el número de identificación (Cédula o Pasaporte).';
      faltanCampos = true;
    } else {
      if (!this.pacienteForm.cedula_incorrecta && this.pacienteForm.tipo_documento === 'cedula' && !this.isValidCedula(this.pacienteForm.cedula)) {
        this.erroresCampos['cedula'] = true;
        if (!mensajeError) mensajeError = 'La cédula ingresada no es una cédula ecuatoriana válida. Si es provisional, marque la casilla correspondiente.';
        faltanCampos = true;
      } else if (this.pacienteForm.tipo_documento === 'pasaporte' && this.pacienteForm.cedula.trim().length < 5) {
        this.erroresCampos['cedula'] = true;
        if (!mensajeError) mensajeError = 'El pasaporte debe tener al menos 5 caracteres.';
        faltanCampos = true;
      }
    }

    // Validar nombres
    if (!this.pacienteForm.nombres || !this.pacienteForm.nombres.trim()) {
      this.erroresCampos['nombres'] = true;
      if (!mensajeError) mensajeError = 'Debe ingresar los nombres del paciente.';
      faltanCampos = true;
    }

    // Validar apellidos
    if (!this.pacienteForm.apellidos || !this.pacienteForm.apellidos.trim()) {
      this.erroresCampos['apellidos'] = true;
      if (!mensajeError) mensajeError = 'Debe ingresar los apellidos del paciente.';
      faltanCampos = true;
    }

    // Validar fecha de nacimiento
    if (!this.pacienteForm.fecha_nacimiento) {
      this.erroresCampos['fecha_nacimiento'] = true;
      if (!mensajeError) mensajeError = 'Debe ingresar la fecha de nacimiento.';
      faltanCampos = true;
    }

    // Validar género / sexo (Obligatorio)
    if (!this.pacienteForm.sexo || !this.pacienteForm.sexo.trim()) {
      this.erroresCampos['sexo'] = true;
      if (!mensajeError) mensajeError = 'Debe seleccionar el género / sexo del paciente.';
      faltanCampos = true;
    }

    // Validar tipo de sangre (Obligatorio)
    if (!this.pacienteForm.tipo_sangre || !this.pacienteForm.tipo_sangre.trim()) {
      this.erroresCampos['tipo_sangre'] = true;
      if (!mensajeError) mensajeError = 'Debe seleccionar el tipo de sangre.';
      faltanCampos = true;
    }

    // Validar alergia permanente (Obligatorio)
    if (!this.pacienteForm.alergia || !this.pacienteForm.alergia.trim()) {
      this.erroresCampos['alergia'] = true;
      if (!mensajeError) mensajeError = 'Debe indicar la información de alergias (o indicar No Sabe).';
      faltanCampos = true;
    }

    // Validar teléfono celular (Obligatorio, con default 0000000000 si no saben)
    if (!this.pacienteForm.telefono || !this.pacienteForm.telefono.toString().trim()) {
      this.pacienteForm.telefono = '0000000000';
    }
    const resValTel = validarTelefono(this.pacienteForm.telefono.toString());
    if (!resValTel.valido) {
      this.erroresCampos['telefono'] = true;
      if (!mensajeError) mensajeError = resValTel.mensaje || 'El formato de teléfono celular no es válido.';
      faltanCampos = true;
    }

    // Validar teléfono domicilio (Opcional)
    if (this.pacienteForm.telefono_domicilio && this.pacienteForm.telefono_domicilio.toString().trim()) {
      const resValDom = validarTelefono(this.pacienteForm.telefono_domicilio.toString());
      if (!resValDom.valido) {
        this.erroresCampos['telefono_domicilio'] = true;
        if (!mensajeError) mensajeError = 'Teléfono domicilio: ' + (resValDom.mensaje || 'Formato no válido.');
        faltanCampos = true;
      }
    }

    // Validar email (Obligatorio para otros roles, OPCIONAL para Médico y TIC)
    if (!this.esMedicoOTic) {
      if (!this.pacienteForm.email || !this.pacienteForm.email.trim()) {
        this.erroresCampos['email'] = true;
        if (!mensajeError) mensajeError = 'Debe ingresar el correo electrónico (o NoTiene@NoTiene.com).';
        faltanCampos = true;
      } else if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(this.pacienteForm.email.trim())) {
        this.erroresCampos['email'] = true;
        if (!mensajeError) mensajeError = 'El formato de correo electrónico ingresado no es válido.';
        faltanCampos = true;
      }
    } else {
      // Médico o TIC: si lo ingresó y es distinto de vacío o por defecto, validar formato
      if (this.pacienteForm.email && this.pacienteForm.email.trim() && this.pacienteForm.email.trim() !== 'NoTiene@NoTiene.com') {
        if (!/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/.test(this.pacienteForm.email.trim())) {
          this.erroresCampos['email'] = true;
          if (!mensajeError) mensajeError = 'El formato de correo electrónico ingresado no es válido.';
          faltanCampos = true;
        }
      }
    }

    // Validar dirección de domicilio (Obligatorio para otros roles, OPCIONAL para Médico y TIC)
    if (!this.esMedicoOTic) {
      if (!this.pacienteForm.direccion || !this.pacienteForm.direccion.trim()) {
        this.erroresCampos['direccion'] = true;
        if (!mensajeError) mensajeError = 'Debe ingresar la dirección de domicilio del paciente.';
        faltanCampos = true;
      }
    }

    // Sincronizar selección predictiva de Parroquia y Barrio
    this.sincronizarParroquiaDesdeBusqueda();
    this.sincronizarBarrioDesdeBusqueda();

    // Consolidar entrada manual de Parroquia y Barrio si se escribió en los inputs de novedad
    if ((this.pacienteForm.parroquia === 'OTRO' || this.pacienteForm.parroquia === '__AGREGAR_NUEVA__') && this.otraParroquiaManual && this.otraParroquiaManual.trim()) {
      this.registrarParroquiaEnLista(this.otraParroquiaManual.trim());
    }
    if ((this.pacienteForm.barrio_sector === 'OTRO' || this.pacienteForm.barrio_sector === '__AGREGAR_NUEVO__') && this.otroBarrioManual && this.otroBarrioManual.trim()) {
      this.registrarBarrioEnLista(this.otroBarrioManual.trim());
    }

    // Auto-registrar en catálogo si es un valor nuevo ingresado
    if (this.pacienteForm.parroquia && !this.listaParroquias.includes(this.pacienteForm.parroquia)) {
      this.registrarParroquiaEnLista(this.pacienteForm.parroquia);
    }
    if (this.pacienteForm.barrio_sector && !this.listaBarrios.includes(this.pacienteForm.barrio_sector)) {
      this.registrarBarrioEnLista(this.pacienteForm.barrio_sector);
    }

    // Validar parroquia (Obligatorio)
    if (!this.pacienteForm.parroquia || !this.pacienteForm.parroquia.trim() || this.pacienteForm.parroquia === '__AGREGAR_NUEVA__') {
      this.erroresCampos['parroquia'] = true;
      if (!mensajeError) mensajeError = 'Debe seleccionar o registrar la parroquia.';
      faltanCampos = true;
    }

    // Validar barrio o sector (Obligatorio)
    if (!this.pacienteForm.barrio_sector || !this.pacienteForm.barrio_sector.trim() || this.pacienteForm.barrio_sector === '__AGREGAR_NUEVO__') {
      this.erroresCampos['barrio_sector'] = true;
      if (!mensajeError) mensajeError = 'Debe seleccionar o registrar el barrio o sector de vivienda.';
      faltanCampos = true;
    }

    // Validar empresa de trabajo (Obligatorio para otros roles, OPCIONAL para Médico y TIC)
    if (!this.esMedicoOTic) {
      if (!this.pacienteForm.empresa || !this.pacienteForm.empresa.trim()) {
        this.erroresCampos['empresa'] = true;
        if (!mensajeError) mensajeError = 'Debe indicar la empresa de trabajo (o indicar No Tiene).';
        faltanCampos = true;
      }
    }

    // Validar puesto o cargo (Obligatorio para otros roles, OPCIONAL para Médico y TIC)
    if (!this.esMedicoOTic) {
      if (!this.pacienteForm.puesto_cargo || !this.pacienteForm.puesto_cargo.trim()) {
        this.erroresCampos['puesto_cargo'] = true;
        if (!mensajeError) mensajeError = 'Debe indicar el puesto o cargo de trabajo (o indicar No Tiene).';
        faltanCampos = true;
      }
    }

    // Validar consentimiento_datos (Obligatorio)
    if (!this.pacienteForm.consentimiento_datos) {
      this.erroresCampos['consentimiento_datos'] = true;
      if (!mensajeError) mensajeError = 'Debe aceptar la Autorización de Datos Personales para continuar.';
      faltanCampos = true;
    }

    // Si falta algún campo obligatorio o con error
    if (faltanCampos) {
      this.presentToast(mensajeError, 'warning');
      // Hacer parpadear y limpiar después de 3 segundos
      setTimeout(() => {
        this.erroresCampos = {};
      }, 3000);
      return;
    }

    if (this.cedulaDuplicada) {
      this.presentToast('La identificación ingresada ya está registrada en el sistema.', 'warning');
      return;
    }

    // Formatear la fecha para MySQL (YYYY-MM-DD)
    const fechaFormateada = this.pacienteForm.fecha_nacimiento.slice(0, 10);
    const datosGuardar = { 
      ...this.pacienteForm, 
      foto: this.pacienteForm.foto || '',
      eliminar_foto: this.pacienteForm.eliminar_foto ? 1 : 0,
      fecha_nacimiento: fechaFormateada,
      cedula_incorrecta: this.pacienteForm.cedula_incorrecta ? 1 : 0
    };

    this.isLoading = true;
    this.authService.savePaciente(datosGuardar).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.status === 'success') {
          this.presentToast(res.message || 'Paciente guardado exitosamente.', 'success');
          this.autoguardadoService.eliminarBorrador('paciente', 'nuevo');
          if (this.pacienteForm?.id_paciente) {
            this.autoguardadoService.eliminarBorrador('paciente', this.pacienteForm.id_paciente);
          }
          this.borradorRestauradoInfo = null;
          this.ultimoGuardadoBorrador = '';
          this.mostrarModal = false;
          this.cargarPacientes(true);
          try {
            sessionStorage.setItem('recargar_pacientes_atencion', 'true');
            if (datosGuardar && datosGuardar.cedula) {
              sessionStorage.setItem('cedula_paciente_nuevo', datosGuardar.cedula);
            }
          } catch (e) {}
        } else {
          this.presentToast(res.message || 'Error al guardar paciente.', 'danger');
        }
      },
      error: (err) => {
        this.isLoading = false;
        console.error('Error al guardar paciente:', err);
        this.presentToast('Error de conexión con el servidor. Sus datos permanecen seguros en el formulario y en el borrador.', 'danger');
      }
    });
  }

  /**
   * DOCUMENTACIÓN: Confirma la eliminación de un paciente y llama al endpoint correspondiente.
   */
  async confirmarEliminacion(paciente: any) {
    if (!this.puedeEliminar) {
      this.presentToast('No tiene permisos para eliminar pacientes.', 'warning');
      return;
    }

    const alert = await this.alertController.create({
      header: 'Confirmar Eliminación',
      message: `¿Está seguro de eliminar al paciente ${paciente.nombres} ${paciente.apellidos}? Esta acción borrará también sus citas y certificados asociados.`,
      buttons: [
        {
          text: 'Cancelar',
          role: 'cancel'
        },
        {
          text: 'Eliminar',
          role: 'destructive',
          handler: () => {
            this.eliminarPaciente(paciente.id_paciente);
          }
        }
      ]
    });
    await alert.present();
  }

  /**
   * DOCUMENTACIÓN: Ejecuta la llamada al backend para borrar físicamente al paciente.
   */
  eliminarPaciente(idPaciente: number) {
    this.isLoading = true;
    this.authService.deletePaciente(idPaciente).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.status === 'success') {
          this.presentToast(res.message || 'Paciente eliminado correctamente.', 'success');
          this.cargarPacientes(true);
        } else {
          this.presentToast(res.message || 'Error al eliminar paciente.', 'danger');
        }
      },
      error: (err) => {
        this.isLoading = false;
        console.error('Error al eliminar paciente:', err);
        this.presentToast('Error de conexión con el servidor.', 'danger');
      }
    });
  }

  /**
   * DOCUMENTACIÓN: Muestra notificaciones tipo Toast en pantalla.
   */
  async presentToast(message: string, color: string = 'primary') {
    const toast = await this.toastController.create({
      message: message,
      duration: 3000,
      color: color,
      position: 'top'
    });
    toast.present();
  }

  /**
   * DOCUMENTACIÓN: Regresa al panel principal de médicos.
   */
  regresarPanel() {
    if (window.history.length > 1) {
      window.history.back();
    } else {
      this.router.navigate(['/sistema-consultorio']);
    }
  }

  // --- LÓGICA DE GESTIÓN DINÁMICA DE PARROQUIAS Y BARRIOS CON BÚSQUEDA Y FILTRADO ---

  onBuscarParroquia(texto: string) {
    this.busquedaParroquia = texto || '';
    this.pacienteForm.parroquia = this.busquedaParroquia.trim().toUpperCase();
    this.mostrarDropdownParroquia = true;
    if (this.erroresCampos['parroquia'] && this.busquedaParroquia.trim()) {
      this.erroresCampos['parroquia'] = false;
    }
  }

  abrirDropdownParroquia() {
    if (this.timerCerrarParroquia) {
      clearTimeout(this.timerCerrarParroquia);
      this.timerCerrarParroquia = null;
    }
    this.mostrarDropdownParroquia = true;
  }

  cerrarDropdownParroquiaConDelay() {
    this.timerCerrarParroquia = setTimeout(() => {
      this.mostrarDropdownParroquia = false;
      this.sincronizarParroquiaDesdeBusqueda();
    }, 250);
  }

  seleccionarParroquia(parr: string) {
    if (this.timerCerrarParroquia) {
      clearTimeout(this.timerCerrarParroquia);
      this.timerCerrarParroquia = null;
    }
    this.pacienteForm.parroquia = parr;
    this.busquedaParroquia = parr;
    this.mostrarDropdownParroquia = false;
    this.erroresCampos['parroquia'] = false;
  }

  limpiarParroquia() {
    this.pacienteForm.parroquia = '';
    this.busquedaParroquia = '';
    this.mostrarDropdownParroquia = true;
  }

  agregarParroquiaDesdeBusqueda() {
    if (this.busquedaParroquia && this.busquedaParroquia.trim()) {
      this.registrarParroquiaEnLista(this.busquedaParroquia.trim());
    }
  }

  sincronizarParroquiaDesdeBusqueda() {
    const query = this.normalizarFiltro(this.busquedaParroquia);
    if (!query) {
      this.pacienteForm.parroquia = '';
      return;
    }
    const encontrada = this.listaParroquiasFiltradas.find(p => this.normalizarFiltro(p) === query);
    if (encontrada) {
      this.pacienteForm.parroquia = encontrada;
      this.busquedaParroquia = encontrada;
    } else {
      this.pacienteForm.parroquia = this.busquedaParroquia.trim().toUpperCase();
    }
  }

  onBuscarBarrio(texto: string) {
    this.busquedaBarrio = texto || '';
    this.pacienteForm.barrio_sector = this.busquedaBarrio.trim().toUpperCase();
    this.mostrarDropdownBarrio = true;
    if (this.erroresCampos['barrio_sector'] && this.busquedaBarrio.trim()) {
      this.erroresCampos['barrio_sector'] = false;
    }
  }

  abrirDropdownBarrio() {
    if (this.timerCerrarBarrio) {
      clearTimeout(this.timerCerrarBarrio);
      this.timerCerrarBarrio = null;
    }
    this.mostrarDropdownBarrio = true;
  }

  cerrarDropdownBarrioConDelay() {
    this.timerCerrarBarrio = setTimeout(() => {
      this.mostrarDropdownBarrio = false;
      this.sincronizarBarrioDesdeBusqueda();
    }, 250);
  }

  seleccionarBarrio(barr: string) {
    if (this.timerCerrarBarrio) {
      clearTimeout(this.timerCerrarBarrio);
      this.timerCerrarBarrio = null;
    }
    this.pacienteForm.barrio_sector = barr;
    this.busquedaBarrio = barr;
    this.mostrarDropdownBarrio = false;
    this.erroresCampos['barrio_sector'] = false;
  }

  limpiarBarrio() {
    this.pacienteForm.barrio_sector = '';
    this.busquedaBarrio = '';
    this.mostrarDropdownBarrio = true;
  }

  agregarBarrioDesdeBusqueda() {
    if (this.busquedaBarrio && this.busquedaBarrio.trim()) {
      this.registrarBarrioEnLista(this.busquedaBarrio.trim());
    }
  }

  sincronizarBarrioDesdeBusqueda() {
    const query = this.normalizarFiltro(this.busquedaBarrio);
    if (!query) {
      this.pacienteForm.barrio_sector = '';
      return;
    }
    const encontrada = this.listaBarriosFiltrados.find(b => this.normalizarFiltro(b) === query);
    if (encontrada) {
      this.pacienteForm.barrio_sector = encontrada;
      this.busquedaBarrio = encontrada;
    } else {
      this.pacienteForm.barrio_sector = this.busquedaBarrio.trim().toUpperCase();
    }
  }

  onParroquiaChange(event: any) {
    const val = event.detail?.value;
    if (val === '__AGREGAR_NUEVA__') {
      this.mostrarInputOtraParroquia = true;
      this.agregarNuevaParroquia();
    } else {
      this.mostrarInputOtraParroquia = false;
    }
  }

  onBarrioChange(event: any) {
    const val = event.detail?.value;
    if (val === '__AGREGAR_NUEVO__') {
      this.mostrarInputOtroBarrio = true;
      this.agregarNuevoBarrio();
    } else {
      this.mostrarInputOtroBarrio = false;
    }
  }

  async agregarNuevaParroquia() {
    const alert = await this.alertController.create({
      header: 'Agregar Parroquia',
      subHeader: 'Si no aparece en la lista, ingrésela aquí',
      message: 'Ingrese el nombre de la parroquia para registrarla en el sistema:',
      inputs: [
        {
          name: 'nombre',
          type: 'text',
          placeholder: 'Ej: MALCHINGUÍ, TABACUNDO...',
          value: this.otraParroquiaManual || ''
        }
      ],
      buttons: [
        {
          text: 'Cancelar',
          role: 'cancel',
          handler: () => {
            if (this.pacienteForm.parroquia === 'OTRO' || this.pacienteForm.parroquia === '__AGREGAR_NUEVA__') {
              this.mostrarInputOtraParroquia = true;
            }
          }
        },
        {
          text: 'Guardar y Agregar',
          handler: (data) => {
            if (!data.nombre || !data.nombre.trim()) {
              this.presentToast('El nombre de la parroquia no puede estar vacío.', 'warning');
              return false;
            }
            this.registrarParroquiaEnLista(data.nombre.trim());
            return true;
          }
        }
      ]
    });
    await alert.present();
  }

  registrarParroquiaEnLista(nombre: string) {
    const nueva = nombre.trim().toUpperCase();
    if (!this.listaParroquias.includes(nueva)) {
      this.listaParroquias.push(nueva);
      this.ordenarListas();
      this.authService.guardarParroquiaOBarrio('parroquia', nueva).subscribe({
        next: () => {
          this.presentToast(`Parroquia "${nueva}" agregada al catálogo.`, 'success');
        },
        error: (err) => {
          console.warn('Error al guardar parroquia en backend:', err);
        }
      });
    }
    this.pacienteForm.parroquia = nueva;
    this.busquedaParroquia = nueva;
    this.mostrarDropdownParroquia = false;
    this.mostrarInputOtraParroquia = false;
    this.otraParroquiaManual = '';
  }

  aplicarOtraParroquiaManual() {
    if (this.otraParroquiaManual && this.otraParroquiaManual.trim()) {
      this.registrarParroquiaEnLista(this.otraParroquiaManual.trim());
    }
  }

  async agregarNuevoBarrio() {
    const alert = await this.alertController.create({
      header: 'Agregar Barrio / Sector',
      subHeader: 'Si no aparece en la lista, ingréselo aquí',
      message: 'Ingrese el nombre del barrio o sector:',
      inputs: [
        {
          name: 'nombre',
          type: 'text',
          placeholder: 'Ej: LA BANDA, 24 DE MAYO...',
          value: this.otroBarrioManual || ''
        }
      ],
      buttons: [
        {
          text: 'Cancelar',
          role: 'cancel',
          handler: () => {
            if (this.pacienteForm.barrio_sector === 'OTRO' || this.pacienteForm.barrio_sector === '__AGREGAR_NUEVO__') {
              this.mostrarInputOtroBarrio = true;
            }
          }
        },
        {
          text: 'Guardar y Agregar',
          handler: (data) => {
            if (!data.nombre || !data.nombre.trim()) {
              this.presentToast('El nombre del barrio o sector no puede estar vacío.', 'warning');
              return false;
            }
            this.registrarBarrioEnLista(data.nombre.trim());
            return true;
          }
        }
      ]
    });
    await alert.present();
  }

  registrarBarrioEnLista(nombre: string) {
    const nuevo = nombre.trim().toUpperCase();
    if (!this.listaBarrios.includes(nuevo)) {
      this.listaBarrios.push(nuevo);
      this.ordenarListas();
      this.authService.guardarParroquiaOBarrio('barrio', nuevo).subscribe({
        next: () => {
          this.presentToast(`Barrio "${nuevo}" agregado al catálogo.`, 'success');
        },
        error: (err) => {
          console.warn('Error al guardar barrio en backend:', err);
        }
      });
    }
    this.pacienteForm.barrio_sector = nuevo;
    this.busquedaBarrio = nuevo;
    this.mostrarDropdownBarrio = false;
    this.mostrarInputOtroBarrio = false;
    this.otroBarrioManual = '';
  }

  aplicarOtroBarrioManual() {
    if (this.otroBarrioManual && this.otroBarrioManual.trim()) {
      this.registrarBarrioEnLista(this.otroBarrioManual.trim());
    }
  }

  // --- GESTIÓN EXCLUSIVA TIC: EDITAR Y ELIMINAR OPCIONES DEL CATÁLOGO ---

  async editarParroquiaSeleccionada() {
    if (!this.esPersonalTic) {
      this.presentToast('Solo el personal TIC tiene permisos para editar opciones del catálogo.', 'warning');
      return;
    }
    const parroquiaActual = this.pacienteForm.parroquia;
    if (!parroquiaActual || parroquiaActual === '__AGREGAR_NUEVA__' || parroquiaActual === 'OTRO') {
      this.presentToast('Seleccione primero una parroquia del catálogo para editar.', 'warning');
      return;
    }

    const alert = await this.alertController.create({
      header: 'Editar Parroquia (Solo TIC)',
      subHeader: `Modificar nombre de "${parroquiaActual}"`,
      message: 'El cambio se actualizará en todo el catálogo y en los expedientes de pacientes existentes.',
      inputs: [
        {
          name: 'nombre_nuevo',
          type: 'text',
          value: parroquiaActual,
          placeholder: 'Nuevo nombre de la parroquia...'
        }
      ],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Guardar Cambios',
          handler: (data) => {
            const nuevo = (data.nombre_nuevo || '').trim().toUpperCase();
            if (!nuevo) {
              this.presentToast('El nombre no puede estar vacío.', 'warning');
              return false;
            }
            if (nuevo === parroquiaActual) return true;

            this.authService.editarParroquiaOBarrio('parroquia', parroquiaActual, nuevo).subscribe({
              next: (res: any) => {
                if (res?.status === 'success') {
                  this.presentToast(`✓ Parroquia actualizada a "${nuevo}".`, 'success');
                  const idx = this.listaParroquias.indexOf(parroquiaActual);
                  if (idx !== -1) this.listaParroquias[idx] = nuevo;
                  this.pacienteForm.parroquia = nuevo;
                  this.busquedaParroquia = nuevo;
                  this.ordenarListas();
                } else {
                  this.presentToast(res?.message || 'Error al actualizar parroquia.', 'danger');
                }
              },
              error: () => this.presentToast('Error de conexión al actualizar.', 'danger')
            });
            return true;
          }
        }
      ]
    });
    await alert.present();
  }

  async eliminarParroquiaSeleccionada() {
    if (!this.esPersonalTic) {
      this.presentToast('Solo el personal TIC tiene permisos para eliminar opciones del catálogo.', 'warning');
      return;
    }
    const parroquiaActual = this.pacienteForm.parroquia;
    if (!parroquiaActual || parroquiaActual === '__AGREGAR_NUEVA__' || parroquiaActual === 'OTRO') {
      this.presentToast('Seleccione primero una parroquia del catálogo para eliminar.', 'warning');
      return;
    }

    const alert = await this.alertController.create({
      header: 'Eliminar Parroquia (Solo TIC)',
      subHeader: `¿Seguro de retirar "${parroquiaActual}" del menú?`,
      message: 'Esta opción ya no aparecerá en el menú desplegable para nuevas selecciones.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Eliminar del Menú',
          role: 'destructive',
          handler: () => {
            this.authService.eliminarParroquiaOBarrio('parroquia', parroquiaActual).subscribe({
              next: (res: any) => {
                if (res?.status === 'success') {
                  this.presentToast(`✓ Parroquia "${parroquiaActual}" eliminada del menú.`, 'success');
                  this.listaParroquias = this.listaParroquias.filter(p => p !== parroquiaActual);
                  this.pacienteForm.parroquia = '';
                  this.busquedaParroquia = '';
                } else {
                  this.presentToast(res?.message || 'Error al eliminar parroquia.', 'danger');
                }
              },
              error: () => this.presentToast('Error de conexión al eliminar.', 'danger')
            });
          }
        }
      ]
    });
    await alert.present();
  }

  async editarBarrioSeleccionado() {
    if (!this.esPersonalTic) {
      this.presentToast('Solo el personal TIC tiene permisos para editar opciones del catálogo.', 'warning');
      return;
    }
    const barrioActual = this.pacienteForm.barrio_sector;
    if (!barrioActual || barrioActual === '__AGREGAR_NUEVO__' || barrioActual === 'OTRO') {
      this.presentToast('Seleccione primero un barrio del catálogo para editar.', 'warning');
      return;
    }

    const alert = await this.alertController.create({
      header: 'Editar Barrio / Sector (Solo TIC)',
      subHeader: `Modificar nombre de "${barrioActual}"`,
      message: 'El cambio se actualizará en todo el catálogo y en los expedientes de pacientes existentes.',
      inputs: [
        {
          name: 'nombre_nuevo',
          type: 'text',
          value: barrioActual,
          placeholder: 'Nuevo nombre del barrio o sector...'
        }
      ],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Guardar Cambios',
          handler: (data) => {
            const nuevo = (data.nombre_nuevo || '').trim().toUpperCase();
            if (!nuevo) {
              this.presentToast('El nombre no puede estar vacío.', 'warning');
              return false;
            }
            if (nuevo === barrioActual) return true;

            this.authService.editarParroquiaOBarrio('barrio', barrioActual, nuevo).subscribe({
              next: (res: any) => {
                if (res?.status === 'success') {
                  this.presentToast(`✓ Barrio actualizado a "${nuevo}".`, 'success');
                  const idx = this.listaBarrios.indexOf(barrioActual);
                  if (idx !== -1) this.listaBarrios[idx] = nuevo;
                  this.pacienteForm.barrio_sector = nuevo;
                  this.busquedaBarrio = nuevo;
                  this.ordenarListas();
                } else {
                  this.presentToast(res?.message || 'Error al actualizar barrio.', 'danger');
                }
              },
              error: () => this.presentToast('Error de conexión al actualizar.', 'danger')
            });
            return true;
          }
        }
      ]
    });
    await alert.present();
  }

  async eliminarBarrioSeleccionado() {
    if (!this.esPersonalTic) {
      this.presentToast('Solo el personal TIC tiene permisos para eliminar opciones del catálogo.', 'warning');
      return;
    }
    const barrioActual = this.pacienteForm.barrio_sector;
    if (!barrioActual || barrioActual === '__AGREGAR_NUEVO__' || barrioActual === 'OTRO') {
      this.presentToast('Seleccione primero un barrio del catálogo para eliminar.', 'warning');
      return;
    }

    const alert = await this.alertController.create({
      header: 'Eliminar Barrio / Sector (Solo TIC)',
      subHeader: `¿Seguro de retirar "${barrioActual}" del menú?`,
      message: 'Esta opción ya no aparecerá en el menú desplegable para nuevas selecciones.',
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Eliminar del Menú',
          role: 'destructive',
          handler: () => {
            this.authService.eliminarParroquiaOBarrio('barrio', barrioActual).subscribe({
              next: (res: any) => {
                if (res?.status === 'success') {
                  this.presentToast(`✓ Barrio "${barrioActual}" eliminado del menú.`, 'success');
                  this.listaBarrios = this.listaBarrios.filter(b => b !== barrioActual);
                  this.pacienteForm.barrio_sector = '';
                  this.busquedaBarrio = '';
                } else {
                  this.presentToast(res?.message || 'Error al eliminar barrio.', 'danger');
                }
              },
              error: () => this.presentToast('Error de conexión al eliminar.', 'danger')
            });
          }
        }
      ]
    });
    await alert.present();
  }

  /**
   * DOCUMENTACIÓN: Escanea los pacientes cargados en memoria y agrega
   * a las listas dinámicas cualquier parroquia o barrio histórico.
   */
  actualizarListasDesdePacientes() {
    this.pacientes.forEach(p => {
      if (p.parroquia) {
        const parrUpper = p.parroquia.trim().toUpperCase();
        if (parrUpper && parrUpper !== 'OTRO' && parrUpper !== '__AGREGAR_NUEVA__' && !this.listaParroquias.includes(parrUpper)) {
          this.listaParroquias.push(parrUpper);
        }
      }
      if (p.barrio_sector) {
        const barrioUpper = p.barrio_sector.trim().toUpperCase();
        if (barrioUpper && barrioUpper !== 'OTRO' && barrioUpper !== '__AGREGAR_NUEVO__' && !this.listaBarrios.includes(barrioUpper)) {
          this.listaBarrios.push(barrioUpper);
        }
      }
    });
    this.ordenarListas();
  }

  ordenarListas() {
    this.listaParroquias = Array.from(new Set(this.listaParroquias.filter(p => p && p.trim() && p.trim() !== 'OTRO' && p.trim() !== '__AGREGAR_NUEVA__'))).sort();
    this.listaBarrios = Array.from(new Set(this.listaBarrios.filter(b => b && b.trim() && b.trim() !== 'OTRO' && b.trim() !== '__AGREGAR_NUEVO__'))).sort();
  }


  // Restablece la contraseña del paciente a su valor por defecto
  async restablecerClavePorDefecto() {
    if (!this.pacienteForm.id_paciente) return;
    
    // Obtener iniciales en minúscula para mostrar en la advertencia
    const primeraNombre = this.pacienteForm.nombres ? this.pacienteForm.nombres.trim().charAt(0).toLowerCase() : '';
    const primeraApellido = this.pacienteForm.apellidos ? this.pacienteForm.apellidos.trim().charAt(0).toLowerCase() : '';
    const defaultClave = `${this.pacienteForm.cedula}${primeraNombre}${primeraApellido}`;

    const alert = await this.alertController.create({
      header: 'Confirmar Restablecimiento',
      message: `¿Estás seguro de restablecer la contraseña de acceso de este paciente? Su clave provisional volverá a ser: "${defaultClave}". Se le pedirá cambiarla en su próximo inicio de sesión.`,
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Restablecer',
          handler: () => {
            this.confirmarRestablecimientoClave();
          }
        }
      ]
    });
    await alert.present();
  }

  confirmarRestablecimientoClave() {
    this.isLoading = true;
    
    // Preparar el payload
    const payload = {
      ...this.pacienteForm,
      reset_password: true,
      
      // Pasar credenciales del operador para la bitácora
      operador_id: JSON.parse(sessionStorage.getItem('auth_session') || '{}').id_usuario || 0,
      operador_usuario: JSON.parse(sessionStorage.getItem('auth_session') || '{}').usuario || 'desconocido',
      operador_nombre: JSON.parse(sessionStorage.getItem('auth_session') || '{}').nombres || 'Usuario Desconocido',
      operador_rol: JSON.parse(sessionStorage.getItem('auth_session') || '{}').rol || 'Ninguno'
    };

    // Llamar al backend guardar_paciente.php (que ahora soporta reset_password)
    this.authService.savePaciente(payload).subscribe({
      next: (res: any) => {
        this.isLoading = false;
        if (res.status === 'success') {
          this.presentToast('Contraseña restablecida exitosamente.', 'success');
          this.cerrarModal();
        } else {
          this.presentToast(res.message || 'Error al restablecer la contraseña.', 'danger');
        }
      },
      error: (err) => {
        this.isLoading = false;
        console.error('Error al restablecer contraseña:', err);
        this.presentToast('Error de conexión con el servidor.', 'danger');
      }
    });
  }

  /**
   * Permite al personal TIC (id_rol = 1) restablecer directamente la contraseña de un paciente.
   */
  async restablecerClavePaciente(p: any) {
    if (!this.esPersonalTic) return;
    const alert = await this.alertController.create({
      header: 'Restablecer Contraseña',
      subHeader: `${p.nombres || ''} ${p.apellidos || ''} (${p.cedula})`,
      inputs: [
        {
          name: 'nueva_password',
          type: 'password',
          placeholder: 'Nueva contraseña (mínimo 6 caracteres)'
        }
      ],
      buttons: [
        { text: 'Cancelar', role: 'cancel' },
        {
          text: 'Guardar',
          handler: (data) => {
            const clave = (data?.nueva_password || '').trim();
            if (clave.length < 6) {
              this.presentToast('La contraseña debe tener al menos 6 caracteres.', 'warning');
              return false;
            }
            this.isLoading = true;
            const apiUrl = (this.authService as any).apiUrl || '';
            (this.authService as any).http.post(`${apiUrl}/actualizar_password_paciente.php`, {
              cedula: p.cedula,
              nueva_password: clave,
              modo_tic: true,
              id_rol: 1
            }).subscribe({
              next: (res: any) => {
                this.isLoading = false;
                if (res?.status === 'success') {
                  this.presentToast('Contraseña del paciente actualizada.', 'success');
                } else {
                  this.presentToast(res?.message || 'No se pudo actualizar la contraseña.', 'danger');
                }
              },
              error: () => {
                this.isLoading = false;
                this.presentToast('Error de conexión con el servidor.', 'danger');
              }
            });
            return true;
          }
        }
      ]
    });
    await alert.present();
  }
}
