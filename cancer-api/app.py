from flask import Flask, request, jsonify, render_template
import tensorflow as tf
from tensorflow.keras.models import load_model
from tensorflow.keras.preprocessing import image
import numpy as np
from flask_cors import CORS
import io
import os
import time
import json
from datetime import datetime


app = Flask(__name__)
CORS(app)


# Paths to models
BREAST_MODEL_PATH = "breast_cancer_tf_model.keras"
LUNG_MODEL_PATH = "lung_cancer_model.keras"



# Load models
lung_model = None
breast_model = None


# Class labels
lung_class_labels = ['benign', 'malignant', 'normal']
breast_class_labels = ['benign', 'malignant', 'normal']


# Model metadata for analytical context
model_metadata = {
    'lung': {
        'name': 'Lung Cancer Detection Model',
        'version': '1.0',
        'architecture': 'EfficientNetB0',
        'input_size': (300, 300),
        'accuracy': 0.92,
        'sensitivity': 0.89,
        'specificity': 0.94,
        'last_updated': '2025-05-15',
        'training_dataset': 'Lung Cancer CT Scan Dataset'
    },
    'breast': {
        'name': 'Breast Cancer Detection Model',
        'version': '1.0',
        'architecture': 'EfficientNetB0',
        'input_size': (150, 150),
        'accuracy': 0.91,
        'sensitivity': 0.88,
        'specificity': 0.93,
        'last_updated': '2025-05-15',
        'training_dataset': 'BUSI Ultrasound Dataset'
    }
}


# Prediction history for analytics
prediction_history = {
    'lung': [],
    'breast': []
}


def load_models():
    """Load both lung and breast cancer models"""
    global lung_model, breast_model
    
    try:
        lung_model = load_model(LUNG_MODEL_PATH)
        print(f"Lung model loaded successfully from {LUNG_MODEL_PATH}")
    except Exception as e:
        print(f"Error loading lung model: {str(e)}")
    
    try:
        breast_model = load_model(BREAST_MODEL_PATH)
        print(f"Breast model loaded successfully from {BREAST_MODEL_PATH}")
    except Exception as e:
        print(f"Error loading breast model: {str(e)}")
    
    return (lung_model is not None, breast_model is not None)


def preprocess_image(img_bytes, target_size):
    """Preprocess image for model prediction"""
    # Read image from bytes
    img = image.load_img(io.BytesIO(img_bytes), target_size=target_size)
    
    # Convert to array and preprocess
    img_array = image.img_to_array(img)
    img_array = np.expand_dims(img_array, axis=0)
    img_array = img_array / 255.0  # Normalize to [0,1]
    
    return img_array


def get_clinical_insights(prediction_data, model_type):
    """Generate clinical insights based on prediction results"""
    prediction = prediction_data['prediction']
    confidence = float(prediction_data['raw_confidence'])
    
    insights = {
        'recommendation': '',
        'follow_up': '',
        'risk_factors': [],
        'confidence_assessment': '',
        'differential_considerations': []
    }
    
    # Set confidence assessment
    if confidence > 0.9:
        insights['confidence_assessment'] = 'High confidence prediction'
    elif confidence > 0.7:
        insights['confidence_assessment'] = 'Moderate confidence prediction'
    else:
        insights['confidence_assessment'] = 'Low confidence prediction - consider additional testing'
    
    # Set recommendations based on prediction and model type
    if prediction == 'malignant':
        if model_type == 'lung':
            insights['recommendation'] = 'Urgent referral to pulmonology/thoracic surgery recommended'
            insights['follow_up'] = 'Consider PET/CT for staging, biopsy for tissue diagnosis'
            insights['risk_factors'] = ['Smoking history', 'Family history', 'Age', 'Environmental exposures']
            insights['differential_considerations'] = ['Primary lung malignancy', 'Metastatic disease', 'Inflammatory process']
        else:  # breast
            insights['recommendation'] = 'Urgent referral to breast surgery/oncology recommended'
            insights['follow_up'] = 'Consider diagnostic mammogram, ultrasound-guided biopsy'
            insights['risk_factors'] = ['Family history', 'Age', 'Genetic factors (BRCA1/2)', 'Hormone replacement therapy']
            insights['differential_considerations'] = ['Invasive ductal carcinoma', 'Invasive lobular carcinoma', 'DCIS']
    
    elif prediction == 'benign':
        if model_type == 'lung':
            insights['recommendation'] = 'Follow-up imaging recommended'
            insights['follow_up'] = 'Repeat CT scan in 3-6 months to assess stability'
            insights['differential_considerations'] = ['Granuloma', 'Hamartoma', 'Inflammatory nodule']
        else:  # breast
            insights['recommendation'] = 'Follow-up imaging recommended'
            insights['follow_up'] = 'Follow-up ultrasound in 3-6 months'
            insights['differential_considerations'] = ['Fibroadenoma', 'Cyst', 'Papilloma']
    
    else:  # normal
        if model_type == 'lung':
            insights['recommendation'] = 'Routine screening as per guidelines'
            insights['follow_up'] = 'Annual low-dose CT if high-risk patient'
        else:  # breast
            insights['recommendation'] = 'Routine screening as per guidelines'
            insights['follow_up'] = 'Annual mammogram if age > 40'
    
    return insights


@app.route('/')
def index():
    """Serve a simple status page"""
    lung_status = "Loaded" if lung_model is not None else "Not loaded"
    breast_status = "Loaded" if breast_model is not None else "Not loaded"
    
    return jsonify({
        'status': 'API is running',
        'models': {
            'lung': lung_status,
            'breast': breast_status
        },
        'endpoints': {
            '/predict': 'POST - Make a prediction (use ?model=lung or ?model=breast)',
            '/health': 'GET - Check API health',
            '/stats': 'GET - Get usage statistics',
            '/model-info': 'GET - Get model information'
        }
    })


@app.route('/predict', methods=['POST'])
def predict():
    """Make a prediction using either lung or breast model"""
    # Determine which model to use
    model_type = request.args.get('model', 'lung').lower()
    
    if model_type not in ['lung', 'breast']:
        return jsonify({'error': 'Invalid model type. Use "lung" or "breast"'}), 400
    
    # Select the appropriate model and parameters
    if model_type == 'lung':
        if lung_model is None:
            return jsonify({'error': 'Lung model not loaded. Please check the model path.'}), 500
        model = lung_model
        class_labels = lung_class_labels
        target_size = (300, 300)
    else:  # breast
        if breast_model is None:
            return jsonify({'error': 'Breast model not loaded. Please check the model path.'}), 500
        model = breast_model
        class_labels = breast_class_labels
        target_size = (150, 150)
    
    if 'image' not in request.files:
        return jsonify({'error': 'No image provided'}), 400
    
    try:
        # Get the image from the request
        file = request.files['image']
        img_bytes = file.read()
        
        # Get optional metadata from the request
        patient_age = request.form.get('patient_age', 'Unknown')
        patient_gender = request.form.get('patient_gender', 'Unknown')
        clinical_notes = request.form.get('clinical_notes', '')
        
        # Record start time for performance metrics
        start_time = time.time()
        
        # Preprocess the image
        processed_image = preprocess_image(img_bytes, target_size)
        
        # Make prediction
        predictions = model.predict(processed_image)
        # Fix: Specify axis in argmax call
        predicted_class_index = np.argmax(predictions[0], axis=0)
        predicted_class = class_labels[predicted_class_index]
        confidence = float(predictions[0][predicted_class_index])
        
        # Calculate processing time
        processing_time = time.time() - start_time
        
        # Prepare detailed response
        prediction_data = {
            'model_type': model_type,
            'prediction': predicted_class,
            'confidence': f"{confidence:.2%}",  # Formatted percentage
            'raw_confidence': confidence,  # Raw value for calculations
            'probabilities': {
                class_labels[i]: f"{float(predictions[0][i]):.2%}" 
                for i in range(len(class_labels))
            },
            'raw_probabilities': {
                class_labels[i]: float(predictions[0][i])
                for i in range(len(class_labels))
            },
            'processing_time_ms': round(processing_time * 1000, 2),
            'timestamp': datetime.now().isoformat(),
            'metadata': {
                'patient_age': patient_age,
                'patient_gender': patient_gender,
                'clinical_notes': clinical_notes
            }
        }
        
        # Generate clinical insights
        clinical_insights = get_clinical_insights(prediction_data, model_type)
        prediction_data['clinical_insights'] = clinical_insights
        
        # Add model confidence context
        prediction_data['confidence_context'] = {
            'threshold_high': 0.9,
            'threshold_medium': 0.7,
            'model_accuracy': model_metadata[model_type]['accuracy'],
            'interpretation': clinical_insights['confidence_assessment']
        }
        
        # Store prediction in history (limited to last 100)
        prediction_history[model_type].append({
            'timestamp': prediction_data['timestamp'],
            'prediction': predicted_class,
            'confidence': confidence
        })
        if len(prediction_history[model_type]) > 100:
            prediction_history[model_type].pop(0)
        
        return jsonify(prediction_data)
    
    except Exception as e:
        return jsonify({
            'error': str(e),
            'model_type': model_type,
            'status': 'failed'
        }), 500


@app.route('/health', methods=['GET'])
def health_check():
    """Health check endpoint"""
    lung_status = "Loaded" if lung_model is not None else "Not loaded"
    breast_status = "Loaded" if breast_model is not None else "Not loaded"
    
    return jsonify({
        'status': 'API is running',
        'models': {
            'lung': lung_status,
            'breast': breast_status
        },
        'timestamp': datetime.now().isoformat()
    })


@app.route('/stats', methods=['GET'])
def get_stats():
    """Get usage statistics"""
    lung_predictions = prediction_history['lung']
    breast_predictions = prediction_history['breast']
    
    # Calculate statistics for lung predictions
    lung_stats = {
        'total_predictions': len(lung_predictions),
        'prediction_counts': {
            'benign': sum(1 for p in lung_predictions if p['prediction'] == 'benign'),
            'malignant': sum(1 for p in lung_predictions if p['prediction'] == 'malignant'),
            'normal': sum(1 for p in lung_predictions if p['prediction'] == 'normal')
        },
        'average_confidence': sum(p['confidence'] for p in lung_predictions) / len(lung_predictions) if lung_predictions else 0
    }
    
    # Calculate statistics for breast predictions
    breast_stats = {
        'total_predictions': len(breast_predictions),
        'prediction_counts': {
            'benign': sum(1 for p in breast_predictions if p['prediction'] == 'benign'),
            'malignant': sum(1 for p in breast_predictions if p['prediction'] == 'malignant'),
            'normal': sum(1 for p in breast_predictions if p['prediction'] == 'normal')
        },
        'average_confidence': sum(p['confidence'] for p in breast_predictions) / len(breast_predictions) if breast_predictions else 0
    }
    
    return jsonify({
        'lung': lung_stats,
        'breast': breast_stats,
        'timestamp': datetime.now().isoformat()
    })


@app.route('/model-info', methods=['GET'])
def get_model_info():
    """Get model information"""
    return jsonify(model_metadata)


if __name__ == '__main__':
    # Load both models at startup
    lung_loaded, breast_loaded = load_models()
    
    if not lung_loaded and not breast_loaded:
        print("WARNING: Neither model loaded successfully. API will have limited functionality.")
    
    app.run(debug=True, host='0.0.0.0', port=5000)
