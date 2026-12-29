<div class="modal fade" id="addCollegesModal" tabindex="-1" aria-labelledby="addCollegesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addCollegesModalLabel">
                    <i class="icon-plus me-2"></i>Add New Colleges
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form id="addCollegesForm" method="POST" action="{{ route('admin.colleges.store') }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <div class="d-flex align-items-center justify-content-between">
                            <p class="text-muted mb-0">Add one or more colleges to the system</p>
                            <span class="badge bg-primary" id="collegeCount">1 College</span>
                        </div>
                    </div>
                    
                    <div class="accordion" id="collegesAccordion">
                        <div class="accordion-item college-accordion-item active" data-index="1">
                            <h2 class="accordion-header" id="headingOne">
                                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="true" aria-controls="collapseOne">
                                    <span class="college-counter">1</span>
                                    <span class="college-title">New College</span>
                                </button>
                            </h2>
                            <div id="collapseOne" class="accordion-collapse collapse show" aria-labelledby="headingOne" data-bs-parent="#collegesAccordion">
                                <div class="accordion-body">
                                    <button type="button" class="remove-college-btn" title="Remove this college">
                                        <i class="icon-trash-2"></i>
                                    </button>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label for="college_name_1" class="form-label">College Name *</label>
                                            <input type="text" class="form-control college-name" id="college_name_1" 
                                                   name="colleges[0][name]" placeholder="e.g., College of Engineering" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="college_code_1" class="form-label">College Code *</label>
                                            <input type="text" class="form-control college-code" id="college_code_1" 
                                                   name="colleges[0][code]" placeholder="e.g., COE" 
                                                   style="text-transform: uppercase;" required>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <button type="button" class="add-another-btn" id="addAnotherCollege">
                        <i class="icon-plus"></i>
                        <span>Add Another College</span>
                    </button>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="tf-button style-2" data-bs-dismiss="modal">
                        <i class="icon-x"></i>Cancel
                    </button>
                    <button type="submit" class="tf-button" id="submitBtn">
                        <span class="loading-spinner">
                            <i class="icon-loader"></i>
                        </span>
                        <i class="icon-check"></i>Save Colleges
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    @vite('resources/css/pages/admin/partials/entry-accordion.css')

@push('scripts')
    @vite('resources/js/pages/admin/colleges/partials/form-fields.js')
@endpush