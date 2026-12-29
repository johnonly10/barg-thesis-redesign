<div class="modal fade" id="addCoursesModal" tabindex="-1" aria-labelledby="addCoursesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCoursesModalLabel">
                    <i class="icon-plus me-2"></i>Add New Courses
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="addCoursesForm" method="POST" action="{{ route('admin.courses.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <p class="text-muted mb-0">Add one or more courses to the system</p>
                            <span class="badge bg-primary" id="courseCount">1 Course</span>
                        </div>
                    </div>
                    
                    <div class="accordion" id="coursesAccordion">
                        <div class="accordion-item course-accordion-item active" data-index="1">
                            <h2 class="accordion-header" id="courseHeadingOne">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#courseCollapseOne" aria-expanded="true" aria-controls="courseCollapseOne">
                                    <span class="course-counter">1</span>
                                    <span class="course-title">New Course</span>
                                </button>
                            </h2>
                            <div id="courseCollapseOne" class="accordion-collapse collapse show" aria-labelledby="courseHeadingOne" data-bs-parent="#coursesAccordion">
                                <div class="accordion-body">
                                    <button type="button" class="remove-course-btn" title="Remove this course">
                                        <i class="icon-trash-2"></i>
                                    </button>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label for="course_name_1" class="form-label">Course Name *</label>
                                            <input type="text" class="form-control course-name" id="course_name_1" 
                                                   name="courses[0][name]" placeholder="e.g., Bachelor of Science in Computer Science" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="course_code_1" class="form-label">Course Code *</label>
                                            <input type="text" class="form-control course-code" id="course_code_1" 
                                                   name="courses[0][code]" placeholder="e.g., BSCS" 
                                                   style="text-transform: uppercase;" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="course_college_id" class="form-label">Select College *</label>
                        <select class="form-control" id="course_college_id" name="college_id" required>
                            <option value="">Select College</option>
                            @foreach($colleges as $college)
                                <option value="{{ $college->id }}">{{ $college->code }} - {{ $college->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    
                    <button type="button" class="add-another-btn" id="addAnotherCourse">
                        <i class="icon-plus"></i>
                        <span>Add Another Course</span>
                    </button>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="tf-button style-2" data-bs-dismiss="modal">
                        <i class="icon-x"></i>Cancel
                    </button>
                    <button type="submit" class="tf-button" id="courseSubmitBtn">
                        <span class="loading-spinner">
                            <i class="icon-loader"></i>
                        </span>
                        <i class="icon-check"></i>Save Courses
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    @vite('resources/css/pages/admin/partials/entry-accordion.css')

@push('scripts')
    @vite('resources/js/pages/admin/courses/partials/form-fields.js')
@endpush