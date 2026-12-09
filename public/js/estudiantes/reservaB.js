document.addEventListener('DOMContentLoaded', () => {
    const config = window.RESERVA_BIBLIOTECA;
    const calendar = document.getElementById('calendarioFechas');
    const monthLabel = document.getElementById('mesActual');
    const calendarStatus = document.getElementById('estadoCalendario');
    const bookingStatus = document.getElementById('mensajeReserva');
    const confirmButton = document.getElementById('confirmarReserva');
    const timeContainer = document.getElementById('horariosContainer');
    const timeTitle = document.getElementById('horariosTitulo');
    const timeButtons = document.getElementById('botonesHorarios');
    const timeStatus = document.getElementById('estadoHorarios');
    const branchButtons = Array.from(document.querySelectorAll('.sede-option'));
    const previousMonthButton = document.getElementById('mesAnterior');
    const nextMonthButton = document.getElementById('mesSiguiente');
    const libraryTimeZone = 'America/Guayaquil';
    const timeSlots = [
        { start: '09:00', end: '10:00' },
        { start: '10:00', end: '11:00' },
        { start: '11:00', end: '12:00' },
        { start: '12:00', end: '13:00' },
        { start: '13:00', end: '14:00' }
    ];

    const getLibraryClock = () => {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: libraryTimeZone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            hourCycle: 'h23'
        }).formatToParts(new Date());
        const getPart = type => parts.find(part => part.type === type).value;

        return {
            date: `${getPart('year')}-${getPart('month')}-${getPart('day')}`,
            time: `${getPart('hour')}:${getPart('minute')}`
        };
    };

    const initialDateParts = getLibraryClock().date.split('-').map(Number);
    const monthCursor = new Date(initialDateParts[0], initialDateParts[1] - 1, 1);

    let selectedBranch = 'MATRIZ';
    let selectedDate = '';
    let selectedTime = '';
    let reservationsByDate = new Map();
    let availabilityLoaded = false;
    let availabilityRequest = 0;
    let loading = false;
    let bookingInProgress = false;

    const dateToIso = (year, month, day) => {
        const twoDigits = value => String(value).padStart(2, '0');
        return `${year}-${twoDigits(month + 1)}-${twoDigits(day)}`;
    };

    const todayIso = () => {
        return getLibraryClock().date;
    };

    const isSlotExpired = (date, start, clock = getLibraryClock()) => (
        date < clock.date || (date === clock.date && start <= clock.time)
    );

    const currentMonthIso = () => dateToIso(monthCursor.getFullYear(), monthCursor.getMonth(), 1).slice(0, 7);

    const setBookingMessage = (message, isError = false) => {
        bookingStatus.textContent = message;
        bookingStatus.className = `text-center text-sm ${isError ? 'text-red-700' : 'text-gray-600'}`;
    };

    const reservationStatusesFor = date => reservationsByDate.get(date) || new Map();
    const addReservationStatus = (date, time, status) => {
        const statuses = reservationStatusesFor(date);
        statuses.set(time, status);
        reservationsByDate.set(date, statuses);
    };

    const renderTimeSlots = () => {
        timeButtons.replaceChildren();

        if (!selectedDate || !availabilityLoaded) {
            timeContainer.classList.add('hidden');
            timeStatus.textContent = '';
            return;
        }

        timeContainer.classList.remove('hidden');
        timeTitle.textContent = `Horarios para ${new Intl.DateTimeFormat('es', {
            dateStyle: 'full'
        }).format(new Date(`${selectedDate}T00:00:00`))}`;

        const clock = getLibraryClock();
        if (selectedTime && isSlotExpired(selectedDate, selectedTime, clock)) {
            selectedTime = '';
            setBookingMessage('El horario seleccionado ya comenzó; elige otro bloque disponible.', true);
        }

        const reservationStatuses = reservationStatusesFor(selectedDate);
        if (selectedTime && reservationStatuses.has(selectedTime)) {
            selectedTime = '';
        }

        timeSlots.forEach(slot => {
            const status = reservationStatuses.get(slot.start);
            const isReserved = status === 'APROBADA';
            const isPending = status === 'PENDIENTE';
            const isExpired = isSlotExpired(selectedDate, slot.start, clock);
            const button = document.createElement('button');
            button.type = 'button';
            const statusLabel = isReserved
                ? ' · Aprobado'
                : isPending
                    ? ' · Pendiente'
                    : isExpired
                        ? ' · Vencido'
                        : '';
            button.textContent = `${slot.start} – ${slot.end}${statusLabel}`;
            button.className = 'rounded-lg border px-3 py-3 text-sm font-semibold transition';
            button.setAttribute('aria-pressed', String(selectedTime === slot.start));

            if (isReserved) {
                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'border-emerald-500', 'bg-emerald-500', 'text-white');
                button.title = 'Reserva aprobada';
            } else if (isPending) {
                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'border-amber-400', 'bg-amber-100', 'text-amber-900');
                button.title = 'Solicitud pendiente de aprobación';
            } else if (isExpired || loading || bookingInProgress) {
                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'border-gray-200', 'bg-gray-200', 'text-gray-500');
            } else if (selectedTime === slot.start) {
                button.classList.add('border-[#479990]', 'bg-emerald-50', 'text-[#1b4785]', 'ring-2', 'ring-[#479990]');
            } else {
                button.classList.add('border-gray-200', 'hover:border-[#479990]', 'hover:bg-emerald-50');
            }

            button.addEventListener('click', () => {
                selectedTime = slot.start;
                timeStatus.textContent = `Horario seleccionado: ${slot.start}–${slot.end}.`;
                renderTimeSlots();
                drawCalendar();
            });

            timeButtons.appendChild(button);
        });

        if (selectedTime) {
            const selectedSlot = timeSlots.find(slot => slot.start === selectedTime);
            timeStatus.textContent = `Horario seleccionado: ${selectedSlot.start}–${selectedSlot.end}.`;
        } else {
            const availableCount = timeSlots.filter(slot => (
                !reservationStatuses.has(slot.start) && !isSlotExpired(selectedDate, slot.start, clock)
            )).length;
            timeStatus.textContent = availableCount
                ? `Quedan ${availableCount} horarios disponibles; cada reserva dura una hora.`
                : 'No quedan horarios disponibles para esta fecha.';
        }
    };

    const drawCalendar = () => {
        const year = monthCursor.getFullYear();
        const month = monthCursor.getMonth();
        const today = todayIso();
        monthLabel.textContent = new Intl.DateTimeFormat('es', { month: 'long', year: 'numeric' }).format(monthCursor);
        calendar.replaceChildren();

        const firstWeekday = (new Date(year, month, 1).getDay() + 6) % 7;
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let blank = 0; blank < firstWeekday; blank += 1) {
            const spacer = document.createElement('span');
            spacer.setAttribute('aria-hidden', 'true');
            calendar.appendChild(spacer);
        }

        for (let day = 1; day <= daysInMonth; day += 1) {
            const isoDate = dateToIso(year, month, day);
            const reservationStatuses = reservationStatusesFor(isoDate);
            const reservedCount = reservationStatuses.size;
            const hasApprovedReservation = Array.from(reservationStatuses.values()).includes('APROBADA');
            const hasPendingReservation = Array.from(reservationStatuses.values()).includes('PENDIENTE');
            const isPast = isoDate < today;
            const button = document.createElement('button');
            button.type = 'button';
            button.textContent = String(day);
            button.className = 'aspect-square rounded-lg border text-sm font-medium transition';
            button.setAttribute('aria-label', new Intl.DateTimeFormat('es', {
                dateStyle: 'full'
            }).format(new Date(year, month, day)));
            if (reservedCount > 0) {
                button.title = `${reservedCount} horario(s) reservado(s)`;
            }

            if (isPast || loading || bookingInProgress || !availabilityLoaded) {
                button.disabled = true;
                button.classList.add('cursor-not-allowed', 'border-gray-200', 'bg-gray-200', 'text-gray-500');
            } else {
                button.classList.add('border-gray-200', 'hover:border-[#479990]', 'hover:bg-emerald-50');
                if (hasApprovedReservation) {
                    button.classList.add('border-emerald-300', 'bg-emerald-50');
                } else if (hasPendingReservation) {
                    button.classList.add('border-amber-300', 'bg-amber-50');
                }
                if (isoDate === selectedDate) {
                    button.classList.remove('border-gray-200');
                    button.classList.add('border-[#479990]', 'bg-emerald-50', 'ring-2', 'ring-[#479990]');
                }
                button.addEventListener('click', () => {
                    selectedDate = isoDate;
                    selectedTime = '';
                    setBookingMessage('');
                    renderTimeSlots();
                    drawCalendar();
                });
            }

            calendar.appendChild(button);
        }

        if (confirmButton) {
            confirmButton.disabled = !config.puedeReservar || !selectedDate || !selectedTime || loading || bookingInProgress
                || !availabilityLoaded || reservationStatusesFor(selectedDate).has(selectedTime)
                || isSlotExpired(selectedDate, selectedTime);
        }
    };

    const loadAvailability = async (preserveSelection = false) => {
        const requestId = ++availabilityRequest;
        if (!preserveSelection) {
            selectedDate = '';
            selectedTime = '';
            setBookingMessage('');
        }
        reservationsByDate = new Map();
        availabilityLoaded = false;
        loading = true;
        calendarStatus.textContent = 'Cargando disponibilidad...';
        drawCalendar();
        renderTimeSlots();

        const query = new URLSearchParams({
            sede: selectedBranch,
            mes: currentMonthIso()
        });

        try {
            const response = await fetch(`${config.baseUrl}/reserva/disponibilidad?${query}`, {
                credentials: 'same-origin'
            });
            const payload = await response.json();

            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'No se pudo cargar la disponibilidad.');
            }

            if (requestId !== availabilityRequest) {
                return;
            }

            reservationsByDate = new Map();
            payload.data.reservas.forEach(reservation => {
                if (!reservationsByDate.has(reservation.fecha)) {
                    reservationsByDate.set(reservation.fecha, new Map());
                }
                reservationsByDate.get(reservation.fecha).set(reservation.hora, reservation.estado);
            });
            availabilityLoaded = true;
            calendarStatus.textContent = 'Selecciona una fecha para ver sus horarios disponibles.';
        } catch (error) {
            if (requestId === availabilityRequest) {
                calendarStatus.textContent = error.message || 'Ocurrió un error al cargar el calendario.';
            }
        } finally {
            if (requestId === availabilityRequest) {
                loading = false;
                drawCalendar();
                renderTimeSlots();
            }
        }
    };

    branchButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (bookingInProgress) {
                return;
            }

            selectedBranch = button.dataset.sede;
            branchButtons.forEach(option => {
                const active = option === button;
                option.setAttribute('aria-pressed', String(active));
                option.classList.toggle('border-[#1b4785]', active);
                option.classList.toggle('bg-blue-50', active);
                option.classList.toggle('border-gray-200', !active);
            });
            loadAvailability();
        });
    });

    previousMonthButton.addEventListener('click', () => {
        if (bookingInProgress) {
            return;
        }

        monthCursor.setMonth(monthCursor.getMonth() - 1);
        const todayParts = todayIso().split('-').map(Number);
        const firstDayOfCurrentMonth = new Date(todayParts[0], todayParts[1] - 1, 1);
        if (monthCursor < firstDayOfCurrentMonth) {
            monthCursor.setTime(firstDayOfCurrentMonth.getTime());
        }
        loadAvailability();
    });

    nextMonthButton.addEventListener('click', () => {
        if (bookingInProgress) {
            return;
        }

        monthCursor.setMonth(monthCursor.getMonth() + 1);
        loadAvailability();
    });

    confirmButton?.addEventListener('click', async () => {
        if (!selectedDate || !selectedTime || !config.puedeReservar || confirmButton.disabled) {
            return;
        }

        const booking = {
            sede: selectedBranch,
            fecha: selectedDate,
            hora: selectedTime,
            mes: currentMonthIso()
        };
        bookingInProgress = true;
        branchButtons.forEach(button => {
            button.disabled = true;
        });
        previousMonthButton.disabled = true;
        nextMonthButton.disabled = true;
        confirmButton.disabled = true;
        drawCalendar();
        renderTimeSlots();
        setBookingMessage('Registrando reserva de una hora...');

        try {
            const response = await fetch(`${config.baseUrl}/reserva/crear`, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    sede: booking.sede,
                    fecha: booking.fecha,
                    hora: booking.hora
                })
            });
            const payload = await response.json();

            if (!response.ok || !payload.success) {
                if (response.status === 409) {
                    await loadAvailability();
                    selectedTime = '';
                    drawCalendar();
                    renderTimeSlots();
                }
                throw new Error(payload.message || 'No se pudo registrar la reserva.');
            }

            addReservationStatus(booking.fecha, booking.hora, payload.data.estado);
            selectedTime = '';
            drawCalendar();
            renderTimeSlots();
            setBookingMessage(`${payload.message} ${booking.hora}–${timeSlots.find(slot => slot.start === booking.hora).end}`);
            calendarStatus.textContent = 'Reserva confirmada. Puedes elegir otro horario disponible.';
        } catch (error) {
            setBookingMessage(error.message || 'Ocurrió un error al registrar la reserva.', true);
            drawCalendar();
            renderTimeSlots();
        } finally {
            bookingInProgress = false;
            branchButtons.forEach(button => {
                button.disabled = false;
            });
            previousMonthButton.disabled = false;
            nextMonthButton.disabled = false;
            drawCalendar();
            renderTimeSlots();
        }
    });

    loadAvailability();
    window.setInterval(() => {
        if (!bookingInProgress && !loading) {
            loadAvailability(true);
        } else {
            drawCalendar();
            renderTimeSlots();
        }
    }, 30_000);
});
